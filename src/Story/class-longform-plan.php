<?php
/**
 * 長編の章・話構成（EXT-C01）と、将来予定／確定した出来事の分離。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Story;

use Mangatica\Episode\EpisodeRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 章（アーク）・将来予定・確定した出来事を扱う。
 *
 * - 章: 長編の章。`planned`（将来予定）と `confirmed`（確定）を分ける。
 * - 将来予定: まだ確定していない展開（`future_plans`）。
 * - 確定した出来事: 制作済みの話で確定した出来事（`confirmed_events`・話番号付き）。
 * - 順序ガード: 前話が未完成なら、次の話の生成系工程を `previous_incomplete` で止める。
 */
final class LongformPlan {

	public const STATUS_PLANNED   = 'planned';
	public const STATUS_CONFIRMED = 'confirmed';

	/**
	 * 章の状態一覧。
	 *
	 * @return string[]
	 */
	public static function arcStatuses(): array {
		return array( self::STATUS_PLANNED, self::STATUS_CONFIRMED );
	}

	/**
	 * 章を追加する。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $args   title（必須）/ summary / status / episodes（話番号の配列）。
	 * @return array|\WP_Error 追加した章。
	 */
	public static function addArc( int $workId, array $args ) {
		$title = isset( $args['title'] ) ? sanitize_text_field( (string) $args['title'] ) : '';
		if ( '' === trim( $title ) ) {
			return new \WP_Error( 'invalid_title', '章のタイトルは必須です。' );
		}
		$status = isset( $args['status'] ) ? (string) $args['status'] : self::STATUS_PLANNED;
		if ( ! in_array( $status, self::arcStatuses(), true ) ) {
			$status = self::STATUS_PLANNED;
		}
		$data = CreativeStore::get( $workId );
		$arc  = array(
			'id'       => self::nextId( $data['arcs'] ),
			'title'    => $title,
			'summary'  => isset( $args['summary'] ) ? sanitize_textarea_field( (string) $args['summary'] ) : '',
			'status'   => $status,
			'episodes' => self::episodeNumbers( isset( $args['episodes'] ) ? $args['episodes'] : array() ),
		);
		$data['arcs'][] = $arc;
		$saved          = CreativeStore::save( $workId, $data );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return $arc;
	}

	/**
	 * 章を削除する。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $arcId  章 ID。
	 * @return bool|\WP_Error
	 */
	public static function removeArc( int $workId, int $arcId ) {
		$data = CreativeStore::get( $workId );
		$hit  = false;
		$arcs = array();
		foreach ( $data['arcs'] as $arc ) {
			if ( (int) ( $arc['id'] ?? 0 ) === $arcId ) {
				$hit = true;
				continue;
			}
			$arcs[] = $arc;
		}
		if ( ! $hit ) {
			return new \WP_Error( 'arc_not_found', '章が見つかりません。' );
		}
		$data['arcs'] = $arcs;
		$saved        = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : true;
	}

	/**
	 * 将来予定を追加する（未確定の展開）。
	 *
	 * @param int    $workId 作品 ID。
	 * @param string $text   予定の内容。
	 * @return array|\WP_Error 追加した予定。
	 */
	public static function addFuturePlan( int $workId, string $text ) {
		$text = sanitize_textarea_field( $text );
		if ( '' === trim( $text ) ) {
			return new \WP_Error( 'invalid_text', '将来予定の内容は必須です。' );
		}
		$data                   = CreativeStore::get( $workId );
		$plan                   = array(
			'id'     => self::nextId( $data['future_plans'] ),
			'text'   => $text,
			'status' => self::STATUS_PLANNED,
		);
		$data['future_plans'][] = $plan;
		$saved                  = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $plan;
	}

	/**
	 * 将来予定を確定させ、確定した出来事へ移す。
	 *
	 * @param int $workId  作品 ID。
	 * @param int $planId  将来予定 ID。
	 * @param int $episode 確定した話番号（0 は未指定）。
	 * @return array|\WP_Error 確定した出来事。
	 */
	public static function confirmFuturePlan( int $workId, int $planId, int $episode = 0 ) {
		$data  = CreativeStore::get( $workId );
		$found = null;
		$rest  = array();
		foreach ( $data['future_plans'] as $plan ) {
			if ( (int) ( $plan['id'] ?? 0 ) === $planId && null === $found ) {
				$found = $plan;
				continue;
			}
			$rest[] = $plan;
		}
		if ( null === $found ) {
			return new \WP_Error( 'plan_not_found', '将来予定が見つかりません。' );
		}
		$event                        = array(
			'id'      => self::nextId( $data['confirmed_events'] ),
			'episode' => max( 0, $episode ),
			'text'    => (string) $found['text'],
		);
		$data['future_plans']         = $rest;
		$data['confirmed_events'][]   = $event;
		$saved                        = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $event;
	}

	/**
	 * 確定した出来事を追加する。
	 *
	 * @param int    $workId  作品 ID。
	 * @param int    $episode 話番号。
	 * @param string $text    出来事。
	 * @return array|\WP_Error 追加した出来事。
	 */
	public static function addConfirmedEvent( int $workId, int $episode, string $text ) {
		$text = sanitize_textarea_field( $text );
		if ( '' === trim( $text ) ) {
			return new \WP_Error( 'invalid_text', '確定した出来事の内容は必須です。' );
		}
		$data  = CreativeStore::get( $workId );
		$event = array(
			'id'      => self::nextId( $data['confirmed_events'] ),
			'episode' => max( 0, $episode ),
			'text'    => $text,
		);
		$data['confirmed_events'][] = $event;
		$saved                      = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $event;
	}

	/**
	 * 前話の順序ガードを切り替える。
	 *
	 * @param int  $workId  作品 ID。
	 * @param bool $enabled 有効にするか。
	 * @return bool|\WP_Error
	 */
	public static function setOrderGuard( int $workId, bool $enabled ) {
		$data                = CreativeStore::get( $workId );
		$data['order_guard'] = $enabled;
		$saved               = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : true;
	}

	/**
	 * 前話が未完成なら WP_Error（`previous_incomplete`）を返す。
	 *
	 * - Creative のデータがある作品で、`order_guard` が有効なときだけ判定する
	 *   （Creative を使わない既存の作品には影響しない）。
	 * - 前話が `completed` または公開済みなら許可する。
	 * - 前話が存在しない（第 1 話など）なら許可する。
	 *
	 * @param int $episodeId エピソード ID。
	 * @return \WP_Error|null
	 */
	public static function previousIncomplete( int $episodeId ): ?\WP_Error {
		if ( ! class_exists( '\Mangatica\Episode\EpisodeRepository' ) ) {
			return null;
		}
		$episode = EpisodeRepository::get( $episodeId );
		if ( ! $episode ) {
			return null;
		}
		$number = (int) $episode['episode_number'];
		$workId = (int) $episode['work_id'];
		if ( $number <= 1 || ! CreativeStore::exists( $workId ) ) {
			return null;
		}
		$data = CreativeStore::get( $workId );
		if ( empty( $data['order_guard'] ) ) {
			return null;
		}
		$previous = EpisodeRepository::getByWorkAndNumber( $workId, $number - 1 );
		if ( ! $previous ) {
			return null;
		}
		$done = 'completed' === (string) $previous['production_status'] || 'published' === (string) $previous['publication_status'];
		if ( $done ) {
			return null;
		}
		return new \WP_Error(
			'previous_incomplete',
			sprintf( '前話（第 %d 話）が未完成のため、この話はまだ生成できません。前話を完成させてください。', $number - 1 )
		);
	}

	/**
	 * 次の ID（既存の最大 ID + 1）。
	 *
	 * @param array $rows 行の配列。
	 * @return int
	 */
	private static function nextId( array $rows ): int {
		$max = 0;
		foreach ( $rows as $row ) {
			$max = max( $max, isset( $row['id'] ) ? (int) $row['id'] : 0 );
		}
		return $max + 1;
	}

	/**
	 * 話番号の配列へ正規化する（0 以下・重複を除く）。
	 *
	 * @param mixed $value 値（配列またはカンマ区切り）。
	 * @return int[]
	 */
	private static function episodeNumbers( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[,\s、]+/u', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$numbers = array();
		foreach ( $value as $item ) {
			$n = (int) $item;
			if ( $n > 0 ) {
				$numbers[ $n ] = $n;
			}
		}
		sort( $numbers );
		return array_values( $numbers );
	}
}
