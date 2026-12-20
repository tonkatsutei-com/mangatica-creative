<?php
/**
 * Mangatica Creative オートローダー。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 名前空間 Mangatica\Creative\ を src/ 配下の class-*.php へ解決する。
 */
class Autoloader {

	/**
	 * 名前空間プレフィックス。
	 */
	private const PREFIX = 'Mangatica\\Creative\\';

	/**
	 * オートローダーを登録する。
	 *
	 * @return void
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * クラス名からファイルを解決して読み込む。
	 *
	 * @param string $class 完全修飾クラス名。
	 * @return void
	 */
	public static function load( string $class ): void {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}
		$relative = substr( $class, strlen( self::PREFIX ) );
		$parts    = explode( '\\', $relative );
		$short    = (string) array_pop( $parts );
		if ( '' === $short ) {
			return;
		}
		$dir  = empty( $parts ) ? '' : implode( '/', $parts ) . '/';
		$base = defined( 'MANGATICA_CREATIVE_PLUGIN_DIR' ) ? MANGATICA_CREATIVE_PLUGIN_DIR : dirname( __DIR__, 2 ) . '/';
		$file = $base . 'src/' . $dir . 'class-' . self::kebab( $short ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * CamelCase を kebab-case へ変換する（例: LongformPlan → longform-plan）。
	 *
	 * @param string $name クラス短名。
	 * @return string
	 */
	private static function kebab( string $name ): string {
		$kebab = preg_replace( '/(?<!^)[A-Z]/', '-$0', $name );
		return strtolower( (string) $kebab );
	}
}
