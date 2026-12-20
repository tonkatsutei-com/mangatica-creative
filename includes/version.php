<?php
/**
 * Mangatica Creative バージョン定義（単一の定義元）。
 *
 * 本ファイルは副作用を持たない定数のみを定義する。
 * CLI / Web の双方から安全に読み込めるよう、以下を行わない:
 *   - require / include
 *   - 出力（echo / print 等）
 *   - DB 接続・ディレクトリ作成・フック登録
 *
 * 参照側は本ファイルを require_once し、MANGATICA_CREATIVE_VERSION を参照する。
 * バージョン値を参照側へハードコードしないこと。
 *
 * @package Mangatica\Creative
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MANGATICA_CREATIVE_VERSION' ) ) {
	define( 'MANGATICA_CREATIVE_VERSION', '0.1.0' );
}
