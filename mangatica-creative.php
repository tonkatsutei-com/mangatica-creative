<?php
/**
 * Plugin Name:       Mangatica Creative
 * Description:       Mangatica の創作拡張（長編の章構成・伏線と人物関係・AI漫画家・ネタ帳・記憶検索・脚本の修正提案）。Core の拡張 API で自己登録する。
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Requires Plugins:  mangatica-core
 * Author:            Mangatica
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mangatica-creative
 * Domain Path:       /languages
 *
 * @package Mangatica\Creative
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// バージョン定義元（副作用なしの定数のみ）。
require_once __DIR__ . '/includes/version.php';

// プラグインのパス・URL を定数化（参照側でハードコードしない）。
if ( ! defined( 'MANGATICA_CREATIVE_PLUGIN_FILE' ) ) {
	define( 'MANGATICA_CREATIVE_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'MANGATICA_CREATIVE_PLUGIN_DIR' ) ) {
	define( 'MANGATICA_CREATIVE_PLUGIN_DIR', __DIR__ . '/' );
}
if ( ! defined( 'MANGATICA_CREATIVE_PLUGIN_URL' ) ) {
	define( 'MANGATICA_CREATIVE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

// オートローダー（Composer 不使用。PSR-4 相当 + class-*.php 命名）。
require_once __DIR__ . '/src/System/class-autoloader.php';
\Mangatica\Creative\System\Autoloader::register();

// Core の拡張登録フックで自己登録する（Core の Bootstrap が fireRegistration で発火する）。
add_action( 'mangatica_register_extensions', array( '\Mangatica\Creative\System\Bootstrap', 'registerExtension' ) );

// フィルタ・管理画面の登録（Core の Bootstrap 初期化＝優先度 5 の後に実行する）。
add_action( 'plugins_loaded', array( '\Mangatica\Creative\System\Bootstrap', 'init' ), 20 );
