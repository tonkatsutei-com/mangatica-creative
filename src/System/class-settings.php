<?php
/**
 * Creative のサイト設定。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creative の設定を読み書きする（サイト単位）。
 *
 * - 保存先: オプション `mangatica_creative_settings`（autoload なし）。
 * - 既定値: ネタ帳の自動補充で 1 回に提案する件数は 3。
 */
final class Settings {

	/**
	 * オプション名。
	 */
	public const OPTION = 'mangatica_creative_settings';

	/**
	 * ネタ補充の件数の上限。
	 */
	public const MAX_IDEA_COUNT = 5;

	/**
	 * 既定値。
	 */
	public const DEFAULTS = array(
		'idea_count' => 3,
	);

	/**
	 * すべての設定を返す（既定値とマージ）。
	 *
	 * @return array
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array_merge( self::DEFAULTS, $stored );
	}

	/**
	 * ネタ補充の件数（1〜MAX_IDEA_COUNT）。
	 *
	 * @return int
	 */
	public static function ideaCount(): int {
		$all = self::all();
		$n   = isset( $all['idea_count'] ) ? (int) $all['idea_count'] : (int) self::DEFAULTS['idea_count'];
		return max( 1, min( self::MAX_IDEA_COUNT, $n ) );
	}

	/**
	 * 設定を保存する（指定したキーだけを更新する）。
	 *
	 * @param array $input 変更するキー（idea_count）。
	 * @return bool
	 */
	public static function update( array $input ): bool {
		$current = self::all();
		if ( array_key_exists( 'idea_count', $input ) ) {
			$current['idea_count'] = max( 1, min( self::MAX_IDEA_COUNT, (int) $input['idea_count'] ) );
		}
		return (bool) update_option( self::OPTION, $current, false );
	}
}
