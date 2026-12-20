<?php
/**
 * Creative の工程ジョブを登録する（冪等キー付き）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

use Mangatica\Core\Settings;
use Mangatica\Creative\Idea\IdeaExpander;
use Mangatica\Creative\License\Capabilities;
use Mangatica\Creative\Script\ScriptAdvisor;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Production\ProductionState;
use Mangatica\Queue\JobRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `creative.ideas.expand`（作品単位）と `creative.script.revise`（エピソード単位）を登録する。
 *
 * Art Studio の `Pipeline::createJob()` と同じ冪等キーの考え方を使う。
 */
final class JobQueue {

	/**
	 * ネタ補充ジョブを登録する（作品単位・episode_id なし）。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $input  入力（request: 要望）。
	 * @return int|\WP_Error ジョブ ID。
	 */
	public static function enqueueIdeas( int $workId, array $input = array() ) {
		if ( $workId <= 0 ) {
			return new \WP_Error( 'invalid_work', '作品を選択してください。' );
		}
		$guard = self::guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		return self::createJob( IdeaExpander::TASK_ID, $workId, 0, $input, 'creative:ideas', 'w' . $workId );
	}

	/**
	 * 脚本評価ジョブを登録する（エピソード単位）。
	 *
	 * @param int $episodeId エピソード ID。
	 * @return int|\WP_Error ジョブ ID。
	 */
	public static function enqueueScriptReview( int $episodeId ) {
		$episode = $episodeId > 0 ? EpisodeRepository::get( $episodeId ) : null;
		if ( ! $episode ) {
			return new \WP_Error( 'episode_not_found', 'エピソードが見つかりません。' );
		}
		$guard = self::guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$scope = 'e' . $episodeId . ':g' . ProductionState::generation( $episode );
		return self::createJob( ScriptAdvisor::TASK_ID, (int) $episode['work_id'], $episodeId, array(), 'creative:script', $scope );
	}

	/**
	 * 契約と制作停止を確認する。
	 *
	 * @return true|\WP_Error
	 */
	private static function guard() {
		if ( ! Capabilities::isActive() ) {
			return new \WP_Error( 'capability_denied', 'Creative のライセンスが有効ではありません（期限切れまたは未認証）。' );
		}
		if ( Settings::isProductionPaused() ) {
			return new \WP_Error( 'production_paused', '制作は停止中です。' );
		}
		return true;
	}

	/**
	 * ジョブを登録する（実行中・待機中の同じジョブは再利用し、完了後は新しいジョブにする）。
	 *
	 * @param string $jobType   タスク ID。
	 * @param int    $workId    作品 ID。
	 * @param int    $episodeId エピソード ID（0 可）。
	 * @param array  $input     入力データ。
	 * @param string $prefix    冪等キーの接頭辞。
	 * @param string $scope     対象（作品・エピソード世代）。
	 * @return int|\WP_Error
	 */
	private static function createJob( string $jobType, int $workId, int $episodeId, array $input, string $prefix, string $scope ) {
		$baseKey  = sprintf( '%s:%s:%s', $prefix, $scope, substr( md5( (string) wp_json_encode( $input ) ), 0, 12 ) );
		$key      = $baseKey;
		$existing = JobRepository::findByIdempotencyKey( $baseKey );
		if ( $existing ) {
			$status = (string) $existing['status'];
			if ( in_array( $status, array( 'pending', 'queued', 'running', 'retry_wait', 'awaiting_provider' ), true ) ) {
				return (int) $existing['id'];
			}
			$key = $baseKey . ':' . time() . ':' . wp_rand( 1000, 9999 );
		}
		$args = array(
			'job_type'        => $jobType,
			'work_id'         => $workId,
			'priority'        => 10,
			'input_data'      => $input,
			'idempotency_key' => $key,
			'max_attempts'    => 2,
		);
		if ( $episodeId > 0 ) {
			$args['episode_id'] = $episodeId;
		}
		$jobId = JobRepository::create( $args );
		if ( $jobId <= 0 ) {
			return new \WP_Error( 'job_create_failed', 'Creative のジョブを登録できませんでした。' );
		}
		return (int) $jobId;
	}
}
