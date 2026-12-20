<?php
/**
 * 伏線・人物関係・成長・世界観の管理（EXT-C02）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Story;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 継続性（伏線の回収状態・人物関係・成長・世界観）を扱う。
 */
final class Continuity {

	public const FORESHADOW_PLANNED  = 'planned';
	public const FORESHADOW_PLANTED  = 'planted';
	public const FORESHADOW_RESOLVED = 'resolved';
	public const FORESHADOW_DROPPED  = 'dropped';

	/**
	 * 伏線の状態一覧。
	 *
	 * @return string[]
	 */
	public static function foreshadowStatuses(): array {
		return array( self::FORESHADOW_PLANNED, self::FORESHADOW_PLANTED, self::FORESHADOW_RESOLVED, self::FORESHADOW_DROPPED );
	}

	/**
	 * 伏線を追加する。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $args   label（必須）/ planted_in / payoff_in / status / notes。
	 * @return array|\WP_Error 追加した伏線。
	 */
	public static function addForeshadowing( int $workId, array $args ) {
		$label = isset( $args['label'] ) ? sanitize_text_field( (string) $args['label'] ) : '';
		if ( '' === trim( $label ) ) {
			return new \WP_Error( 'invalid_label', '伏線の内容は必須です。' );
		}
		$status = isset( $args['status'] ) ? (string) $args['status'] : self::FORESHADOW_PLANNED;
		if ( ! in_array( $status, self::foreshadowStatuses(), true ) ) {
			$status = self::FORESHADOW_PLANNED;
		}
		$data                    = CreativeStore::get( $workId );
		$row                     = array(
			'id'         => self::nextId( $data['foreshadowing'] ),
			'label'      => $label,
			'planted_in' => max( 0, isset( $args['planted_in'] ) ? (int) $args['planted_in'] : 0 ),
			'payoff_in'  => max( 0, isset( $args['payoff_in'] ) ? (int) $args['payoff_in'] : 0 ),
			'status'     => $status,
			'notes'      => isset( $args['notes'] ) ? sanitize_textarea_field( (string) $args['notes'] ) : '',
		);
		$data['foreshadowing'][] = $row;
		$saved                   = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $row;
	}

	/**
	 * 伏線の状態を変更する（回収・断念・撤回）。
	 *
	 * @param int    $workId 作品 ID。
	 * @param int    $id     伏線 ID。
	 * @param string $status 状態。
	 * @return bool|\WP_Error
	 */
	public static function setForeshadowingStatus( int $workId, int $id, string $status ) {
		if ( ! in_array( $status, self::foreshadowStatuses(), true ) ) {
			return new \WP_Error( 'invalid_status', '伏線の状態が不正です。' );
		}
		$data  = CreativeStore::get( $workId );
		$found = false;
		foreach ( $data['foreshadowing'] as $index => $row ) {
			if ( (int) ( $row['id'] ?? 0 ) === $id ) {
				$data['foreshadowing'][ $index ]['status'] = $status;
				$found                                     = true;
				break;
			}
		}
		if ( ! $found ) {
			return new \WP_Error( 'foreshadowing_not_found', '伏線が見つかりません。' );
		}
		$saved = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : true;
	}

	/**
	 * 伏線を削除する。
	 *
	 * @param int $workId 作品 ID。
	 * @param int $id     伏線 ID。
	 * @return bool|\WP_Error
	 */
	public static function removeForeshadowing( int $workId, int $id ) {
		$data = CreativeStore::get( $workId );
		$hit  = false;
		$rest = array();
		foreach ( $data['foreshadowing'] as $row ) {
			if ( (int) ( $row['id'] ?? 0 ) === $id ) {
				$hit = true;
				continue;
			}
			$rest[] = $row;
		}
		if ( ! $hit ) {
			return new \WP_Error( 'foreshadowing_not_found', '伏線が見つかりません。' );
		}
		$data['foreshadowing'] = $rest;
		$saved                 = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : true;
	}

	/**
	 * 未回収の伏線（planned / planted）を返す。
	 *
	 * @param int $workId 作品 ID。
	 * @return array[]
	 */
	public static function openForeshadowing( int $workId ): array {
		$data = CreativeStore::get( $workId );
		$open = array();
		foreach ( $data['foreshadowing'] as $row ) {
			$status = isset( $row['status'] ) ? (string) $row['status'] : '';
			if ( in_array( $status, array( self::FORESHADOW_PLANNED, self::FORESHADOW_PLANTED ), true ) ) {
				$open[] = $row;
			}
		}
		return $open;
	}

	/**
	 * 人物関係を追加する。
	 *
	 * @param int    $workId   作品 ID。
	 * @param string $a        人物 A。
	 * @param string $b        人物 B。
	 * @param string $relation 関係。
	 * @param string $notes    メモ。
	 * @return array|\WP_Error 追加した関係。
	 */
	public static function addRelationship( int $workId, string $a, string $b, string $relation, string $notes = '' ) {
		$a        = sanitize_text_field( $a );
		$b        = sanitize_text_field( $b );
		$relation = sanitize_text_field( $relation );
		if ( '' === trim( $a ) || '' === trim( $b ) ) {
			return new \WP_Error( 'invalid_character', '人物関係には 2 名の人物名が必要です。' );
		}
		if ( '' === trim( $relation ) ) {
			return new \WP_Error( 'invalid_relation', '関係の内容は必須です。' );
		}
		$data                    = CreativeStore::get( $workId );
		$row                     = array(
			'id'       => self::nextId( $data['relationships'] ),
			'a'        => $a,
			'b'        => $b,
			'relation' => $relation,
			'notes'    => sanitize_textarea_field( $notes ),
		);
		$data['relationships'][] = $row;
		$saved                   = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $row;
	}

	/**
	 * 人物の成長（変化）を追加する。
	 *
	 * @param int    $workId      作品 ID。
	 * @param string $character   人物名。
	 * @param string $description 変化の内容。
	 * @param int    $episode     話番号（0 は未指定）。
	 * @return array|\WP_Error 追加した成長。
	 */
	public static function addGrowth( int $workId, string $character, string $description, int $episode = 0 ) {
		$character   = sanitize_text_field( $character );
		$description = sanitize_textarea_field( $description );
		if ( '' === trim( $character ) || '' === trim( $description ) ) {
			return new \WP_Error( 'invalid_growth', '人物名と変化の内容は必須です。' );
		}
		$data             = CreativeStore::get( $workId );
		$row              = array(
			'id'          => self::nextId( $data['growth'] ),
			'character'   => $character,
			'description' => $description,
			'episode'     => max( 0, $episode ),
		);
		$data['growth'][] = $row;
		$saved            = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $row;
	}

	/**
	 * 世界観（ルール・場所・メモ）を保存する。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $args   rules / locations（配列または改行区切り）/ notes。
	 * @return array|\WP_Error 保存した世界観。
	 */
	public static function saveWorld( int $workId, array $args ) {
		$data          = CreativeStore::get( $workId );
		$data['world'] = array(
			'rules'     => self::lines( isset( $args['rules'] ) ? $args['rules'] : array() ),
			'locations' => self::lines( isset( $args['locations'] ) ? $args['locations'] : array() ),
			'notes'     => isset( $args['notes'] ) ? sanitize_textarea_field( (string) $args['notes'] ) : '',
		);
		$saved         = CreativeStore::save( $workId, $data );
		return is_wp_error( $saved ) ? $saved : $data['world'];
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
	 * 文字列のリストへ正規化する（改行区切りも可）。
	 *
	 * @param mixed $value 値。
	 * @return string[]
	 */
	private static function lines( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\r\n]+/u', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $item ) {
			$text = is_scalar( $item ) ? sanitize_text_field( (string) $item ) : '';
			if ( '' !== trim( $text ) ) {
				$out[] = $text;
			}
		}
		return array_values( $out );
	}
}
