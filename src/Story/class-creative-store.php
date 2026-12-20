<?php
/**
 * Creative の作品データの読み書き（作品単位）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Story;

use Mangatica\Work\WorkRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `works.story_bible['creative']` を読み出し・補完・保存する。
 *
 * Core の `story_bible` は `ArrayUtils::deepMerge` で更新されるため、
 * `creative` キーを追加しても Core の他のキー（genre 等）は保持される。
 */
final class CreativeStore {

	/**
	 * `story_bible` 内のキー。
	 */
	public const KEY = 'creative';

	/**
	 * データ構造の版。
	 */
	public const VERSION = 1;

	/**
	 * 既定値（空の作品データ）。
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'version'          => self::VERSION,
			'order_guard'      => true,
			'arcs'             => array(),
			'future_plans'     => array(),
			'confirmed_events' => array(),
			'foreshadowing'    => array(),
			'relationships'    => array(),
			'growth'           => array(),
			'world'            => array(
				'rules'     => array(),
				'locations' => array(),
				'notes'     => '',
			),
			'persona'          => array(
				'pen_name'    => '',
				'personality' => '',
				'tendencies'  => array(),
				'profile'     => '',
			),
			'updated_at'       => '',
		);
	}

	/**
	 * Creative のデータが保存済みか（未保存の作品は順序ガード等の対象にしない）。
	 *
	 * @param int $workId 作品 ID。
	 * @return bool
	 */
	public static function exists( int $workId ): bool {
		$work = WorkRepository::get( $workId );
		if ( ! $work ) {
			return false;
		}
		$story = WorkRepository::decodeField( $work, 'story_bible' );
		return isset( $story[ self::KEY ] ) && is_array( $story[ self::KEY ] );
	}

	/**
	 * 作品の Creative データを取得する（既定値を補完する）。
	 *
	 * @param int $workId 作品 ID。
	 * @return array
	 */
	public static function get( int $workId ): array {
		$work = WorkRepository::get( $workId );
		if ( ! $work ) {
			return self::defaults();
		}
		$story = WorkRepository::decodeField( $work, 'story_bible' );
		$data  = isset( $story[ self::KEY ] ) && is_array( $story[ self::KEY ] ) ? $story[ self::KEY ] : array();
		return self::normalize( $data );
	}

	/**
	 * 作品の Creative データを保存する。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $data   データ。
	 * @return array|\WP_Error 保存後のデータ。
	 */
	public static function save( int $workId, array $data ) {
		$work = WorkRepository::get( $workId );
		if ( ! $work ) {
			return new \WP_Error( 'work_not_found', '作品が見つかりません。' );
		}
		$data              = self::normalize( $data );
		$data['version']   = self::VERSION;
		$data['updated_at'] = gmdate( 'Y-m-d H:i:s' );

		$story                 = WorkRepository::decodeField( $work, 'story_bible' );
		$story[ self::KEY ]    = $data;
		if ( ! WorkRepository::update( $workId, array( 'story_bible' => $story ) ) ) {
			return new \WP_Error( 'save_failed', 'Creative のデータを保存できませんでした。' );
		}
		return $data;
	}

	/**
	 * 既定値を補完し、型を揃える。
	 *
	 * @param array $data 入力データ。
	 * @return array
	 */
	public static function normalize( array $data ): array {
		$out = self::defaults();

		$out['order_guard'] = ! isset( $data['order_guard'] ) || ! empty( $data['order_guard'] );

		foreach ( array( 'arcs', 'future_plans', 'confirmed_events', 'foreshadowing', 'relationships', 'growth' ) as $key ) {
			$out[ $key ] = self::rows( isset( $data[ $key ] ) ? $data[ $key ] : array() );
		}

		$world = isset( $data['world'] ) && is_array( $data['world'] ) ? $data['world'] : array();
		$out['world'] = array(
			'rules'     => self::strings( isset( $world['rules'] ) ? $world['rules'] : array() ),
			'locations' => self::strings( isset( $world['locations'] ) ? $world['locations'] : array() ),
			'notes'     => isset( $world['notes'] ) ? (string) $world['notes'] : '',
		);

		$persona = isset( $data['persona'] ) && is_array( $data['persona'] ) ? $data['persona'] : array();
		$out['persona'] = array(
			'pen_name'    => isset( $persona['pen_name'] ) ? (string) $persona['pen_name'] : '',
			'personality' => isset( $persona['personality'] ) ? (string) $persona['personality'] : '',
			'tendencies'  => self::strings( isset( $persona['tendencies'] ) ? $persona['tendencies'] : array() ),
			'profile'     => isset( $persona['profile'] ) ? (string) $persona['profile'] : '',
		);

		$out['updated_at'] = isset( $data['updated_at'] ) ? (string) $data['updated_at'] : '';

		return $out;
	}

	/**
	 * 行のリスト（配列の配列）へ揃える。
	 *
	 * @param mixed $value 値。
	 * @return array[]
	 */
	private static function rows( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$rows = array();
		foreach ( $value as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}
		return array_values( $rows );
	}

	/**
	 * 文字列のリストへ揃える。
	 *
	 * @param mixed $value 値。
	 * @return string[]
	 */
	private static function strings( $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\r\n]+/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$text = trim( (string) $item );
				if ( '' !== $text ) {
					$out[] = $text;
				}
			}
		}
		return array_values( $out );
	}
}
