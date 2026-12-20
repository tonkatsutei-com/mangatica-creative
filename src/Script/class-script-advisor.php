<?php
/**
 * 脚本の評価・修正提案（EXT-C05・タスク creative.script.revise）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Script;

use Mangatica\Core\Settings;
use Mangatica\Creative\License\Capabilities;
use Mangatica\Creative\System\AiRunner;
use Mangatica\Creative\System\ContextBuilder;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Production\ProductionState;
use Mangatica\Task\TaskResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * エピソードの脚本とネームを文脈に渡し、評価と修正提案を構造化出力で受け取る。
 *
 * 結果は `production_data.creative.script_review` に保存する。
 * 検証用に `mangatica_creative_script_revise_result` フィルタで AI の結果を差し替えられる。
 */
final class ScriptAdvisor {

	public const TASK_ID       = 'creative.script.revise';
	public const FILTER_RESULT = 'mangatica_creative_script_revise_result';

	/**
	 * 出力スキーマ。
	 *
	 * @return array
	 */
	public static function schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'score'       => array( 'type' => 'integer' ),
				'summary'     => array( 'type' => 'string' ),
				'suggestions' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'panel' => array( 'type' => 'string' ),
							'issue' => array( 'type' => 'string' ),
							'fix'   => array( 'type' => 'string' ),
						),
						'required'   => array( 'issue', 'fix' ),
					),
				),
			),
			'required'   => array( 'score', 'summary', 'suggestions' ),
		);
	}

	/**
	 * プロンプト（ファイル → フォールバック）。
	 *
	 * @return string
	 */
	public static function prompt(): string {
		$file = ( defined( 'MANGATICA_CREATIVE_PLUGIN_DIR' ) ? MANGATICA_CREATIVE_PLUGIN_DIR : dirname( __DIR__, 2 ) . '/' ) . 'resources/prompts/creative.script.revise.md';
		$text = '';
		if ( is_readable( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- 同梱プロンプトの読み込み。
			$text = (string) file_get_contents( $file );
		}
		if ( '' !== trim( $text ) ) {
			return $text;
		}
		return "作品「{{work_title}}」第{{episode_number}}話「{{episode_title}}」の脚本を評価し、修正案を提案してください。\n脚本:\n{{script_json}}\nネーム:\n{{storyboard_json}}\n設定:\n{{story_bible}}\nAI漫画家:\n{{persona}}\n確定した出来事:\n{{confirmed_events}}\n未回収の伏線: {{open_foreshadowing}}\nJSON のみで返してください。";
	}

	/**
	 * 工程ハンドラ。
	 *
	 * @param array $job   ジョブ行。
	 * @param array $input 入力データ（未使用）。
	 * @return TaskResult
	 */
	public static function handle( array $job, array $input ): TaskResult {
		$episodeId = isset( $job['episode_id'] ) ? (int) $job['episode_id'] : 0;
		if ( $episodeId <= 0 ) {
			return TaskResult::failure( self::TASK_ID, 'invalid_job', 'エピソード ID がありません。', array( 'retryable' => false ) );
		}
		if ( ! Capabilities::isActive() ) {
			return TaskResult::failure( self::TASK_ID, 'capability_denied', 'Creative のライセンスが有効ではありません（期限切れまたは未認証）。', array( 'retryable' => false ) );
		}
		if ( Settings::isProductionPaused() ) {
			return TaskResult::failure( self::TASK_ID, 'production_paused', '制作は停止中です。', array( 'retryable' => false ) );
		}
		$episode = EpisodeRepository::get( $episodeId );
		if ( ! $episode ) {
			return TaskResult::failure( self::TASK_ID, 'episode_not_found', 'エピソードが見つかりません。', array( 'retryable' => false ) );
		}
		$workId = (int) $episode['work_id'];
		$script = EpisodeRepository::decodeField( $episode, 'script' );
		if ( empty( $script['panels'] ) ) {
			return TaskResult::failure( self::TASK_ID, 'script_missing', '評価できる脚本がありません。先に脚本を生成してください。', array( 'retryable' => false ) );
		}

		$context = ContextBuilder::forWork( $workId );
		if ( empty( $context ) ) {
			return TaskResult::failure( self::TASK_ID, 'work_not_found', '作品が見つかりません。', array( 'retryable' => false ) );
		}
		$context['episode_title']   = (string) $episode['title'];
		$context['episode_number']  = (string) (int) $episode['episode_number'];
		$context['script_json']     = (string) wp_json_encode( $script, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$context['storyboard_json'] = (string) wp_json_encode( EpisodeRepository::decodeField( $episode, 'storyboard' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

		$override = apply_filters( self::FILTER_RESULT, null, $context, $job, $episodeId );
		if ( is_wp_error( $override ) ) {
			return TaskResult::failure( self::TASK_ID, (string) $override->get_error_code(), (string) $override->get_error_message(), array( 'retryable' => false ) );
		}

		$usage = array();
		$meta  = array();
		if ( is_array( $override ) ) {
			$data  = $override;
			$model = 'override';
		} else {
			$result = AiRunner::run( self::TASK_ID, $context, $job, $workId, $episodeId );
			if ( ! $result->success ) {
				$meta = is_array( $result->meta ) ? $result->meta : array();
				return TaskResult::failure( self::TASK_ID, (string) $result->errorCode, (string) $result->errorMessage, $meta );
			}
			$data  = is_array( $result->data ) ? $result->data : array();
			$usage = is_array( $result->usage ) ? $result->usage : array();
			$model = isset( $result->meta['model'] ) ? (string) $result->meta['model'] : '';
		}

		$review               = self::normalizeReview( $data );
		$review['model']      = $model;
		$review['checked_at'] = gmdate( 'Y-m-d H:i:s' );
		$review['episode_id'] = $episodeId;
		ProductionState::mergeRoot(
			$episodeId,
			'creative',
			array(
				'used'          => true,
				'script_review' => $review,
			)
		);

		if ( '' !== $model ) {
			$meta['model'] = $model;
		}
		return TaskResult::success( self::TASK_ID, $review, $usage, $meta );
	}

	/**
	 * 出力を正規化する。
	 *
	 * @param array $data 出力データ。
	 * @return array
	 */
	private static function normalizeReview( array $data ): array {
		$score       = isset( $data['score'] ) ? max( 0, min( 100, (int) $data['score'] ) ) : 0;
		$summary     = isset( $data['summary'] ) ? sanitize_textarea_field( (string) $data['summary'] ) : '';
		$suggestions = array();
		$raw         = isset( $data['suggestions'] ) && is_array( $data['suggestions'] ) ? $data['suggestions'] : array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$issue = isset( $row['issue'] ) ? sanitize_textarea_field( (string) $row['issue'] ) : '';
			$fix   = isset( $row['fix'] ) ? sanitize_textarea_field( (string) $row['fix'] ) : '';
			if ( '' === trim( $issue ) && '' === trim( $fix ) ) {
				continue;
			}
			$suggestions[] = array(
				'panel' => isset( $row['panel'] ) ? sanitize_text_field( (string) $row['panel'] ) : '',
				'issue' => $issue,
				'fix'   => $fix,
			);
			if ( count( $suggestions ) >= 10 ) {
				break;
			}
		}
		return array(
			'score'       => $score,
			'summary'     => $summary,
			'suggestions' => $suggestions,
		);
	}
}
