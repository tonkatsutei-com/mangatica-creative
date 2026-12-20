<?php
/**
 * Creative の AI 工程を実行する共通ランナー。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

use Mangatica\AI\Gateway;
use Mangatica\Budget\Budget;
use Mangatica\Task\TaskRegistry;
use Mangatica\Task\TaskResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 予算の予約・精算と Gateway の呼び出しを 1 箇所にまとめる。
 *
 * Art Studio の `Evaluation` と同じ手順（予約 → Gateway → 精算）を行う。
 */
final class AiRunner {

	/**
	 * テキスト工程の既定の最大トークン数。
	 */
	public const DEFAULT_MAX_TOKENS = 2048;

	/**
	 * タスクを実行する。
	 *
	 * @param string $taskId    タスク ID。
	 * @param array  $context   プロンプト変数。
	 * @param array  $job       ジョブ行。
	 * @param int    $workId    作品 ID。
	 * @param int    $episodeId エピソード ID（0 可）。
	 * @param array  $options   Gateway の追加オプション。
	 * @return TaskResult
	 */
	public static function run( string $taskId, array $context, array $job, int $workId, int $episodeId = 0, array $options = array() ): TaskResult {
		$task = TaskRegistry::get( $taskId );
		if ( ! $task ) {
			return TaskResult::failure( $taskId, 'task_missing', 'タスクが登録されていません。', array( 'retryable' => false ) );
		}

		$jobId    = isset( $job['id'] ) ? (int) $job['id'] : 0;
		$estimate = Budget::estimate( $taskId );
		$reserved = Budget::reserve(
			array(
				'task_type'  => $taskId,
				'work_id'    => $workId,
				'episode_id' => $episodeId,
				'job_id'     => $jobId,
				'estimate'   => $estimate,
			)
		);
		if ( is_wp_error( $reserved ) ) {
			return TaskResult::failure( $taskId, (string) $reserved->get_error_code(), (string) $reserved->get_error_message(), array( 'retryable' => false ) );
		}

		$options = array_merge(
			array(
				'usage_refs' => array(
					'work_id'        => $workId,
					'episode_id'     => $episodeId,
					'job_id'         => $jobId,
					'reservation_id' => (int) $reserved['id'],
					'estimated_cost' => $estimate,
				),
				'attempts'   => isset( $job['attempts'] ) ? (int) $job['attempts'] : 0,
				'max_tokens' => self::DEFAULT_MAX_TOKENS,
			),
			$options
		);

		try {
			$result = ( new Gateway() )->run( $task, $context, $options );
		} catch ( \Throwable $e ) {
			$result = TaskResult::failure( $taskId, 'exception', $e->getMessage() );
		}
		Budget::settleByResult( (int) $reserved['id'], $result, $estimate );
		return $result;
	}
}
