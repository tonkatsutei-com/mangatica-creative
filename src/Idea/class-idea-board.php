<?php
/**
 * ネタ帳（EXT-C04）: 比較・却下履歴。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Idea;

use Mangatica\Idea\IdeaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core のネタ（`mangatica_ideas`）を Creative のネタ帳として扱う。
 *
 * - 補充（AI 生成）は `IdeaExpander` が行う。
 * - ここでは候補・却下履歴・使用済みの一覧、比較、却下と復帰を扱う。
 * - 他作品のネタは操作しない（作品の一致を必ず確認する）。
 */
final class IdeaBoard {

	/**
	 * 候補のネタ一覧。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $limit  件数。
	 * @return array[]
	 */
	public static function candidates( int $workId, int $limit = 20 ): array {
		return IdeaRepository::listByWork( $workId, 'candidate', $limit );
	}

	/**
	 * 却下したネタの履歴。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $limit  件数。
	 * @return array[]
	 */
	public static function rejected( int $workId, int $limit = 20 ): array {
		return IdeaRepository::listByWork( $workId, 'rejected', $limit );
	}

	/**
	 * 使用済みのネタ。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $limit  件数。
	 * @return array[]
	 */
	public static function used( int $workId, int $limit = 20 ): array {
		return IdeaRepository::listByWork( $workId, 'used', $limit );
	}

	/**
	 * 指定した ID のネタを並べて返す（比較用。作品の一致しないものは除く）。
	 *
	 * @param int   $workId 作品 ID。
	 * @param int[] $ids    ネタ ID。
	 * @return array[]
	 */
	public static function compare( int $workId, array $ids ): array {
		$rows = array();
		foreach ( $ids as $id ) {
			$id   = (int) $id;
			$idea = $id > 0 ? IdeaRepository::get( $id ) : null;
			if ( $idea && (int) $idea['work_id'] === $workId ) {
				$rows[] = $idea;
			}
		}
		return $rows;
	}

	/**
	 * ネタを却下する（却下履歴として `rejected` にする）。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $ideaId ネタ ID。
	 * @return bool|\WP_Error
	 */
	public static function reject( int $workId, int $ideaId ) {
		$idea = self::owned( $workId, $ideaId );
		if ( is_wp_error( $idea ) ) {
			return $idea;
		}
		if ( ! IdeaRepository::setStatus( (int) $idea['id'], 'rejected' ) ) {
			return new \WP_Error( 'update_failed', 'ネタを却下できませんでした。' );
		}
		return true;
	}

	/**
	 * 却下したネタを候補へ戻す。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $ideaId ネタ ID。
	 * @return bool|\WP_Error
	 */
	public static function restore( int $workId, int $ideaId ) {
		$idea = self::owned( $workId, $ideaId );
		if ( is_wp_error( $idea ) ) {
			return $idea;
		}
		if ( ! IdeaRepository::setStatus( (int) $idea['id'], 'candidate' ) ) {
			return new \WP_Error( 'update_failed', 'ネタを候補へ戻せませんでした。' );
		}
		return true;
	}

	/**
	 * ネタを取得し、作品に属することを確認する。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $ideaId ネタ ID。
	 * @return array|\WP_Error
	 */
	private static function owned( int $workId, int $ideaId ) {
		$idea = IdeaRepository::get( $ideaId );
		if ( ! $idea || (int) $idea['work_id'] !== $workId ) {
			return new \WP_Error( 'idea_not_found', 'ネタが見つかりません。' );
		}
		return $idea;
	}
}
