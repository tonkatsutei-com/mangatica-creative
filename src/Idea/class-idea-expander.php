<?php
/**
 * ネタ帳の自動補充（EXT-C04・タスク creative.ideas.expand）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Idea;

use Mangatica\Core\Settings;
use Mangatica\Creative\License\Capabilities;
use Mangatica\Creative\System\AiRunner;
use Mangatica\Creative\System\ContextBuilder;
use Mangatica\Creative\System\Settings as CreativeSettings;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Idea\IdeaRepository;
use Mangatica\Production\ProductionState;
use Mangatica\Task\TaskResult;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ネタ候補を AI で補充し、`mangatica_ideas` へ `source=creative` で登録する。
 *
 * 検証用に `mangatica_creative_ideas_result` フィルタで AI の結果を差し替えられる。
 */
final class IdeaExpander {

	public const TASK_ID       = 'creative.ideas.expand';
	public const FILTER_RESULT = 'mangatica_creative_ideas_result';

	/**
	 * 出力スキーマ。
	 *
	 * @return array
	 */
	public static function schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'ideas' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'title'   => array( 'type' => 'string' ),
							'content' => array( 'type' => 'string' ),
							'reason'  => array( 'type' => 'string' ),
						),
						'required'   => array( 'title', 'content' ),
					),
				),
			),
			'required'   => array( 'ideas' ),
		);
	}

	/**
	 * プロンプト（ファイル → フォールバック）。
	 *
	 * @return string
	 */
	public static function prompt(): string {
		$file = ( defined( 'MANGATICA_CREATIVE_PLUGIN_DIR' ) ? MANGATICA_CREATIVE_PLUGIN_DIR : dirname( __DIR__, 2 ) . '/' ) . 'resources/prompts/creative.ideas.expand.md';
		$text = '';
		if ( is_readable( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- 同梱プロンプトの読み込み。
			$text = (string) file_get_contents( $file );
		}
		if ( '' !== trim( $text ) ) {
			return $text;
		}
		return "作品「{{work_title}}」の次の1話分のネタを{{count}}件提案してください。\n作品の説明: {{work_description}}\n設定:\n{{story_bible}}\n人物: {{characters}}\nAI漫画家:\n{{persona}}\n既存のネタ: {{existing_ideas}}\n却下したネタ: {{rejected_ideas}}\n確定した出来事:\n{{confirmed_events}}\n未回収の伏線: {{open_foreshadowing}}\n要望: {{request}}\nJSON のみで返してください。";
	}

	/**
	 * 工程ハンドラ。
	 *
	 * @param array $job   ジョブ行。
	 * @param array $input 入力データ（request: 要望）。
	 * @return TaskResult
	 */
	public static function handle( array $job, array $input ): TaskResult {
		$episodeId = isset( $job['episode_id'] ) ? (int) $job['episode_id'] : 0;
		$workId    = isset( $job['work_id'] ) ? (int) $job['work_id'] : 0;
		if ( $workId <= 0 && $episodeId > 0 ) {
			$episode = EpisodeRepository::get( $episodeId );
			$workId  = $episode ? (int) $episode['work_id'] : 0;
		}
		if ( $workId <= 0 ) {
			return TaskResult::failure( self::TASK_ID, 'invalid_job', '作品 ID がありません。', array( 'retryable' => false ) );
		}
		if ( ! Capabilities::isActive() ) {
			return TaskResult::failure( self::TASK_ID, 'capability_denied', 'Creative のライセンスが有効ではありません（期限切れまたは未認証）。', array( 'retryable' => false ) );
		}
		if ( Settings::isProductionPaused() ) {
			return TaskResult::failure( self::TASK_ID, 'production_paused', '制作は停止中です。', array( 'retryable' => false ) );
		}

		$context = ContextBuilder::forWork( $workId );
		if ( empty( $context ) ) {
			return TaskResult::failure( self::TASK_ID, 'work_not_found', '作品が見つかりません。', array( 'retryable' => false ) );
		}
		$count              = CreativeSettings::ideaCount();
		$context['count']   = (string) $count;
		$request            = isset( $input['request'] ) ? sanitize_textarea_field( (string) $input['request'] ) : '';
		$context['request'] = '' !== $request ? $request : (string) $context['work_description'];

		$override = apply_filters( self::FILTER_RESULT, null, $context, $job, $workId );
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

		$ideas = self::normalizeIdeas( $data, $count );
		if ( empty( $ideas ) ) {
			return TaskResult::failure( self::TASK_ID, 'ideas_empty', 'ネタの提案が空でした。', array( 'retryable' => true ) );
		}

		$ids = array();
		foreach ( $ideas as $idea ) {
			$id = IdeaRepository::insert(
				array(
					'work_id'     => $workId,
					'title'       => $idea['title'],
					'content'     => $idea['content'],
					'source'      => 'creative',
					'source_data' => array(
						'task'   => self::TASK_ID,
						'reason' => $idea['reason'],
						'model'  => $model,
					),
					'status'      => 'candidate',
				)
			);
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		if ( empty( $ids ) ) {
			return TaskResult::failure( self::TASK_ID, 'idea_save_failed', 'ネタを保存できませんでした。', array( 'retryable' => false ) );
		}

		if ( $episodeId > 0 ) {
			ProductionState::mergeRoot(
				$episodeId,
				'creative',
				array(
					'used'             => true,
					'last_idea_expand' => array(
						'ids'   => $ids,
						'count' => count( $ids ),
						'at'    => gmdate( 'Y-m-d H:i:s' ),
					),
				)
			);
		}

		if ( '' !== $model ) {
			$meta['model'] = $model;
		}
		return TaskResult::success( self::TASK_ID, array( 'idea_ids' => $ids, 'count' => count( $ids ) ), $usage, $meta );
	}

	/**
	 * AI の出力をネタ候補の配列へ正規化する。
	 *
	 * @param array $data  出力データ。
	 * @param int   $count 最大件数。
	 * @return array[]
	 */
	private static function normalizeIdeas( array $data, int $count ): array {
		$raw   = isset( $data['ideas'] ) && is_array( $data['ideas'] ) ? $data['ideas'] : array();
		$ideas = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$title   = isset( $row['title'] ) ? sanitize_text_field( (string) $row['title'] ) : '';
			$content = isset( $row['content'] ) ? sanitize_textarea_field( (string) $row['content'] ) : '';
			if ( '' === trim( $title ) || '' === trim( $content ) ) {
				continue;
			}
			$ideas[] = array(
				'title'   => $title,
				'content' => $content,
				'reason'  => isset( $row['reason'] ) ? sanitize_textarea_field( (string) $row['reason'] ) : '',
			);
			if ( count( $ideas ) >= $count ) {
				break;
			}
		}
		return $ideas;
	}
}
