<?php
/**
 * Creative の初期化・拡張登録。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

use Mangatica\Creative\Admin\AdminPage;
use Mangatica\Creative\Idea\IdeaExpander;
use Mangatica\Creative\License\Capabilities;
use Mangatica\Creative\Script\ScriptAdvisor;
use Mangatica\Creative\Story\LongformPlan;
use Mangatica\Creative\Update\UpdateChecker;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Extension\ExtensionRegistry;
use Mangatica\Extension\FeatureRegistry;
use Mangatica\Extension\WorkflowRegistry;
use Mangatica\Production\ProductionState;
use Mangatica\Task\Task;
use Mangatica\Task\TaskHandlers;
use Mangatica\Task\TaskRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core の拡張 API（PLAN §12）へ自己登録し、契約制御・順序ガード・管理画面を登録する。
 */
class Bootstrap {

	public const EXTENSION_ID = 'mangatica/creative';
	public const PRODUCT      = 'creative';
	public const PROVIDER_URL = 'https://mangatica.tonkatsutei.com/';

	/**
	 * 必要 Core 版（`mangatica_job_pre_run` フックを提供する 0.13.0 以上）。
	 */
	public const REQUIRES_CORE = '0.13.0';
	public const API_VERSION   = 1;

	/**
	 * 提供機能 ID。
	 */
	public const FEATURES = array(
		'manga.plan.longform',
		'manga.story.continuity',
		'manga.creator.persona',
		'manga.idea.expand',
		'manga.memory.recall',
	);

	public const TASK_IDEAS_EXPAND  = 'creative.ideas.expand';
	public const TASK_SCRIPT_REVISE = 'creative.script.revise';
	public const WORKFLOW_IDEA      = 'creative.idea';
	public const WORKFLOW_SCRIPT    = 'creative.script';

	/**
	 * 前話順序ガードの対象にする生成系タスク（Creative 側の工程は接頭辞で判定する）。
	 */
	private const GENERATION_TASKS = array( 'idea.generate', 'script.generate', 'storyboard.generate', 'artwork.render' );

	/**
	 * 初期化済みフラグ。
	 *
	 * @var bool
	 */
	private static bool $initialized = false;

	/**
	 * 拡張の自己登録（Core の mangatica_register_extensions フック）。
	 *
	 * @return void
	 */
	public static function registerExtension(): void {
		if ( ! class_exists( '\Mangatica\Extension\ExtensionRegistry' ) ) {
			return;
		}
		$result = ExtensionRegistry::register(
			array(
				'id'            => self::EXTENSION_ID,
				'name'          => 'Mangatica Creative',
				'version'       => defined( 'MANGATICA_CREATIVE_VERSION' ) ? MANGATICA_CREATIVE_VERSION : '0.0.0',
				'requires_core' => self::REQUIRES_CORE,
				'api_version'   => self::API_VERSION,
				'features'      => self::FEATURES,
				'provider_url'  => self::PROVIDER_URL,
			)
		);
		if ( true !== $result ) {
			return;
		}

		foreach ( self::FEATURES as $feature ) {
			FeatureRegistry::registerImplementation( $feature, 'creative/' . $feature, self::EXTENSION_ID );
		}

		TaskRegistry::register( new Task( self::TASK_IDEAS_EXPAND, 1, 'text.structured', IdeaExpander::schema(), IdeaExpander::prompt(), 1 ) );
		TaskHandlers::register( self::TASK_IDEAS_EXPAND, array( IdeaExpander::class, 'handle' ) );
		TaskRegistry::register( new Task( self::TASK_SCRIPT_REVISE, 1, 'text.structured', ScriptAdvisor::schema(), ScriptAdvisor::prompt(), 1 ) );
		TaskHandlers::register( self::TASK_SCRIPT_REVISE, array( ScriptAdvisor::class, 'handle' ) );

		WorkflowRegistry::register( self::WORKFLOW_IDEA, array( self::TASK_IDEAS_EXPAND ), self::EXTENSION_ID );
		WorkflowRegistry::register( self::WORKFLOW_SCRIPT, array( self::TASK_SCRIPT_REVISE ), self::EXTENSION_ID );
	}

	/**
	 * フィルタ・管理画面を登録する（plugins_loaded・Core の初期化後）。
	 *
	 * @return void
	 */
	public static function init(): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		add_filter( 'mangatica_feature_available', array( __CLASS__, 'filterFeatureAvailable' ), 10, 2 );
		add_filter( 'mangatica_job_pre_run', array( __CLASS__, 'filterJobPreRun' ), 10, 3 );
		add_filter( 'mangatica_price_table', array( __CLASS__, 'filterPriceTable' ) );
		add_action( 'init', array( __CLASS__, 'loadTextdomain' ) );
		AdminPage::registerHooks();
		UpdateChecker::register();
	}

	/**
	 * 概算価格表へ Creative の工程を追加する（`mangatica_price_table`）。
	 *
	 * @param mixed $table 価格表。
	 * @return array
	 */
	public static function filterPriceTable( $table ): array {
		if ( ! is_array( $table ) ) {
			$table = array();
		}
		foreach ( array( self::TASK_IDEAS_EXPAND, self::TASK_SCRIPT_REVISE ) as $taskId ) {
			if ( ! isset( $table[ $taskId ] ) ) {
				$table[ $taskId ] = 0.005;
			}
		}
		return $table;
	}

	/**
	 * 機能の利用可否フィルタ（`mangatica_feature_available`）。
	 *
	 * @param bool   $available 実装が 1 件以上あるか（Core の既定値）。
	 * @param string $feature   機能 ID。
	 * @return bool
	 */
	public static function filterFeatureAvailable( $available, $feature = '' ): bool {
		if ( ! in_array( (string) $feature, self::FEATURES, true ) ) {
			return (bool) $available;
		}
		if ( ! $available ) {
			return false;
		}
		return Capabilities::isActive();
	}

	/**
	 * ジョブ実行直前の契約確認・前話順序ガード（`mangatica_job_pre_run`）。
	 *
	 * @param true|\WP_Error $allowed 実行の可否。
	 * @param array          $job     ジョブ行。
	 * @param array          $input   入力データ（未使用）。
	 * @return true|\WP_Error
	 */
	public static function filterJobPreRun( $allowed, $job = array(), $input = array() ) {
		if ( is_wp_error( $allowed ) || false === $allowed ) {
			return $allowed;
		}
		if ( ! is_array( $job ) ) {
			return $allowed;
		}
		$taskId    = isset( $job['job_type'] ) ? (string) $job['job_type'] : '';
		$episodeId = isset( $job['episode_id'] ) ? (int) $job['episode_id'] : 0;

		$isCreativeTask = 0 === strpos( $taskId, 'creative.' );
		$usesCreative   = $episodeId > 0 && self::episodeUsesCreative( $episodeId );
		if ( ( $isCreativeTask || $usesCreative ) && ! Capabilities::isActive() ) {
			return new \WP_Error(
				'capability_denied',
				'Creative のライセンスが有効ではありません（期限切れまたは未認証）。既存のデータは保持されます。'
			);
		}

		if ( $episodeId > 0 && self::isGenerationTask( $taskId ) ) {
			$previous = LongformPlan::previousIncomplete( $episodeId );
			if ( is_wp_error( $previous ) ) {
				return $previous;
			}
		}
		return $allowed;
	}

	/**
	 * エピソードが Creative を使用しているか（production_data の `creative.used`）。
	 *
	 * @param int $episodeId エピソード ID。
	 * @return bool
	 */
	public static function episodeUsesCreative( int $episodeId ): bool {
		if ( ! class_exists( '\Mangatica\Episode\EpisodeRepository' ) || ! class_exists( '\Mangatica\Production\ProductionState' ) ) {
			return false;
		}
		$episode = EpisodeRepository::get( $episodeId );
		if ( ! $episode ) {
			return false;
		}
		$state = ProductionState::get( $episode );
		return ! empty( $state['creative']['used'] );
	}

	/**
	 * 前話順序ガードの対象にする生成系タスクか。
	 *
	 * @param string $taskId タスク ID。
	 * @return bool
	 */
	private static function isGenerationTask( string $taskId ): bool {
		if ( 0 === strpos( $taskId, 'creative.' ) || 0 === strpos( $taskId, 'artstudio.' ) ) {
			return true;
		}
		return in_array( $taskId, self::GENERATION_TASKS, true );
	}

	/**
	 * 翻訳ファイルを読み込む（テキストドメインはプラグイン slug と一致させる）。
	 *
	 * @return void
	 */
	public static function loadTextdomain(): void {
		if ( ! defined( 'MANGATICA_CREATIVE_PLUGIN_FILE' ) ) {
			return;
		}
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- 同梱の .mo を読み込むために必要。
		load_plugin_textdomain(
			'mangatica-creative',
			false,
			dirname( plugin_basename( MANGATICA_CREATIVE_PLUGIN_FILE ) ) . '/languages'
		);
	}
}
