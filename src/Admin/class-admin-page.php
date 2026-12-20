<?php
/**
 * Creative の管理画面（Mangatica Creative）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Admin;

use Mangatica\Creative\Creator\Persona;
use Mangatica\Creative\Idea\IdeaBoard;
use Mangatica\Creative\License\Capabilities;
use Mangatica\Creative\License\Status;
use Mangatica\Creative\Memory\MemoryRecall;
use Mangatica\Creative\Story\Continuity;
use Mangatica\Creative\Story\CreativeStore;
use Mangatica\Creative\Story\LongformPlan;
use Mangatica\Creative\System\JobQueue;
use Mangatica\Creative\System\Settings;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Production\ProductionState;
use Mangatica\Work\WorkRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creative の管理画面（6 タブ）。
 *
 * HTML は resources/templates/admin-license.php へ分離し、
 * 実行コードは値の準備・エスケープ・保存・検証だけを行う（PLAN §08 UI・§14）。
 */
final class AdminPage {

	/**
	 * 画面 slug。
	 */
	public const PAGE_SLUG = 'mangatica-creative';

	/**
	 * 表示するタブを表すクエリ引数（GET）。
	 */
	public const QUERY_TAB = 'mangatica_tab';

	/**
	 * 対象作品を表すクエリ引数（GET）。
	 */
	public const QUERY_WORK = 'mangatica_work_id';

	/**
	 * 記憶検索の語を表すクエリ引数（GET）。
	 */
	public const QUERY_QUERY = 'mangatica_q';

	/**
	 * 画面全体のケイパビリティ（Core の権限モデル）。
	 */
	public const CAPABILITY = 'manage_mangatica_licenses';

	/**
	 * 作品データの編集に必要なケイパビリティ（Core の作品編集と同じ）。
	 */
	public const CAP_EDIT = 'edit_mangatica_work';

	/**
	 * AI 工程の登録に必要なケイパビリティ（Core の制作実行と同じ）。
	 */
	public const CAP_GENERATE = 'generate_mangatica_episodes';

	public const ACTION_SAVE      = 'mangatica_creative_save_license';
	public const ACTION_REFRESH   = 'mangatica_creative_refresh_license';
	public const ACTION_SETTINGS  = 'mangatica_creative_save_settings';
	public const ACTION_LONGFORM  = 'mangatica_creative_longform';
	public const ACTION_CONTINUITY = 'mangatica_creative_continuity';
	public const ACTION_PERSONA   = 'mangatica_creative_persona';
	public const ACTION_IDEAS     = 'mangatica_creative_ideas';
	public const ACTION_SCRIPT    = 'mangatica_creative_script';

	/**
	 * フックを登録する。
	 *
	 * @return void
	 */
	public static function registerHooks(): void {
		add_action( 'admin_menu', array( __CLASS__, 'addMenu' ) );
		add_action( 'admin_post_' . self::ACTION_SAVE, array( __CLASS__, 'handleSave' ) );
		add_action( 'admin_post_' . self::ACTION_REFRESH, array( __CLASS__, 'handleRefresh' ) );
		add_action( 'admin_post_' . self::ACTION_SETTINGS, array( __CLASS__, 'handleSettings' ) );
		add_action( 'admin_post_' . self::ACTION_LONGFORM, array( __CLASS__, 'handleLongform' ) );
		add_action( 'admin_post_' . self::ACTION_CONTINUITY, array( __CLASS__, 'handleContinuity' ) );
		add_action( 'admin_post_' . self::ACTION_PERSONA, array( __CLASS__, 'handlePersona' ) );
		add_action( 'admin_post_' . self::ACTION_IDEAS, array( __CLASS__, 'handleIdeas' ) );
		add_action( 'admin_post_' . self::ACTION_SCRIPT, array( __CLASS__, 'handleScript' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueueAssets' ) );
	}

	/**
	 * 管理メニューを登録する（Core・Art Studio の次）。
	 *
	 * @return void
	 */
	public static function addMenu(): void {
		add_menu_page(
			esc_html__( 'Mangatica Creative', 'mangatica-creative' ),
			esc_html__( 'Mangatica Creative', 'mangatica-creative' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-edit',
			60
		);
	}

	/**
	 * スタイル・スクリプトを読み込む（この画面のみ）。
	 *
	 * @param string $hook 現在の管理画面フック。
	 * @return void
	 */
	public static function enqueueAssets( $hook ): void {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}
		$base = defined( 'MANGATICA_CREATIVE_PLUGIN_URL' ) ? MANGATICA_CREATIVE_PLUGIN_URL : '';
		$ver  = defined( 'MANGATICA_CREATIVE_VERSION' ) ? MANGATICA_CREATIVE_VERSION : '0.0.0';
		wp_enqueue_style( 'mangatica-creative-admin', $base . 'assets/css/admin.css', array(), $ver );
		wp_enqueue_script( 'mangatica-creative-admin', $base . 'assets/js/admin.js', array(), $ver, true );
	}

	/**
	 * 画面を描画する。
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'この画面を表示する権限がありません。', 'mangatica-creative' ), '', array( 'response' => 403 ) );
		}
		$base = defined( 'MANGATICA_CREATIVE_PLUGIN_DIR' ) ? MANGATICA_CREATIVE_PLUGIN_DIR : dirname( __DIR__, 2 ) . '/';
		$file = $base . 'resources/templates/admin-license.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		$model = self::model();
		include $file;
	}

	/**
	 * ライセンスキーを保存して検証する（admin-post）。
	 *
	 * @return void
	 */
	public static function handleSave(): void {
		self::guard( self::CAPABILITY, self::ACTION_SAVE );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$license = isset( $_POST['mangatica_license_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['mangatica_license_key'] ) ) : '';
		$license = trim( $license );
		Capabilities::setLicense( $license );
		self::redirect( '' === $license ? 'cleared' : 'saved', array( self::QUERY_TAB => 'license' ) );
	}

	/**
	 * 今すぐ再検証する（admin-post）。
	 *
	 * @return void
	 */
	public static function handleRefresh(): void {
		self::guard( self::CAPABILITY, self::ACTION_REFRESH );
		Capabilities::refresh();
		self::redirect( 'refreshed', array( self::QUERY_TAB => 'license' ) );
	}

	/**
	 * ネタ補充の件数を保存する（admin-post）。
	 *
	 * @return void
	 */
	public static function handleSettings(): void {
		self::guard( self::CAPABILITY, self::ACTION_SETTINGS );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$count = isset( $_POST['mangatica_idea_count'] ) ? absint( wp_unslash( (string) $_POST['mangatica_idea_count'] ) ) : (int) Settings::DEFAULTS['idea_count'];
		Settings::update( array( 'idea_count' => $count ) );
		self::redirect( 'settings_saved', array( self::QUERY_TAB => 'ideas' ) );
	}

	/**
	 * 長編（章・将来予定・確定した出来事・順序ガード）の操作（admin-post）。
	 *
	 * @return void
	 */
	public static function handleLongform(): void {
		self::guard( self::CAP_EDIT, self::ACTION_LONGFORM );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$workId = isset( $_POST['mangatica_work_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_work_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$op    = isset( $_POST['mangatica_op'] ) ? sanitize_key( wp_unslash( (string) $_POST['mangatica_op'] ) ) : '';
		$extra = array(
			self::QUERY_TAB  => 'longform',
			self::QUERY_WORK => $workId,
		);
		if ( $workId <= 0 ) {
			self::redirect( 'work_missing', $extra );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$post = wp_unslash( $_POST );

		switch ( $op ) {
			case 'add_arc':
				$result = LongformPlan::addArc(
					$workId,
					array(
						'title'    => isset( $post['mangatica_arc_title'] ) ? (string) $post['mangatica_arc_title'] : '',
						'summary'  => isset( $post['mangatica_arc_summary'] ) ? (string) $post['mangatica_arc_summary'] : '',
						'status'   => isset( $post['mangatica_arc_status'] ) ? (string) $post['mangatica_arc_status'] : '',
						'episodes' => isset( $post['mangatica_arc_episodes'] ) ? (string) $post['mangatica_arc_episodes'] : '',
					)
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'arc_added', $extra );
				return;
			case 'remove_arc':
				$result = LongformPlan::removeArc( $workId, isset( $post['mangatica_arc_id'] ) ? (int) $post['mangatica_arc_id'] : 0 );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'arc_removed', $extra );
				return;
			case 'add_plan':
				$result = LongformPlan::addFuturePlan( $workId, isset( $post['mangatica_plan_text'] ) ? (string) $post['mangatica_plan_text'] : '' );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'plan_added', $extra );
				return;
			case 'confirm_plan':
				$result = LongformPlan::confirmFuturePlan(
					$workId,
					isset( $post['mangatica_plan_id'] ) ? (int) $post['mangatica_plan_id'] : 0,
					isset( $post['mangatica_event_episode'] ) ? (int) $post['mangatica_event_episode'] : 0
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'plan_confirmed', $extra );
				return;
			case 'add_event':
				$result = LongformPlan::addConfirmedEvent(
					$workId,
					isset( $post['mangatica_event_episode'] ) ? (int) $post['mangatica_event_episode'] : 0,
					isset( $post['mangatica_event_text'] ) ? (string) $post['mangatica_event_text'] : ''
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'event_added', $extra );
				return;
			case 'toggle_guard':
				$result = LongformPlan::setOrderGuard( $workId, ! empty( $post['mangatica_order_guard'] ) );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'guard_saved', $extra );
				return;
		}
		self::redirect( 'failed', $extra );
	}

	/**
	 * 継続性（伏線・人物関係・成長・世界観）の操作（admin-post）。
	 *
	 * @return void
	 */
	public static function handleContinuity(): void {
		self::guard( self::CAP_EDIT, self::ACTION_CONTINUITY );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$workId = isset( $_POST['mangatica_work_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_work_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$op    = isset( $_POST['mangatica_op'] ) ? sanitize_key( wp_unslash( (string) $_POST['mangatica_op'] ) ) : '';
		$extra = array(
			self::QUERY_TAB  => 'continuity',
			self::QUERY_WORK => $workId,
		);
		if ( $workId <= 0 ) {
			self::redirect( 'work_missing', $extra );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$post = wp_unslash( $_POST );

		switch ( $op ) {
			case 'add_foreshadow':
				$result = Continuity::addForeshadowing(
					$workId,
					array(
						'label'      => isset( $post['mangatica_foreshadow_label'] ) ? (string) $post['mangatica_foreshadow_label'] : '',
						'planted_in' => isset( $post['mangatica_foreshadow_planted'] ) ? (int) $post['mangatica_foreshadow_planted'] : 0,
						'payoff_in'  => isset( $post['mangatica_foreshadow_payoff'] ) ? (int) $post['mangatica_foreshadow_payoff'] : 0,
						'notes'      => isset( $post['mangatica_foreshadow_notes'] ) ? (string) $post['mangatica_foreshadow_notes'] : '',
					)
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'foreshadow_added', $extra );
				return;
			case 'foreshadow_status':
				$result = Continuity::setForeshadowingStatus(
					$workId,
					isset( $post['mangatica_foreshadow_id'] ) ? (int) $post['mangatica_foreshadow_id'] : 0,
					isset( $post['mangatica_foreshadow_status'] ) ? (string) $post['mangatica_foreshadow_status'] : ''
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'foreshadow_updated', $extra );
				return;
			case 'remove_foreshadow':
				$result = Continuity::removeForeshadowing( $workId, isset( $post['mangatica_foreshadow_id'] ) ? (int) $post['mangatica_foreshadow_id'] : 0 );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'foreshadow_removed', $extra );
				return;
			case 'add_relation':
				$result = Continuity::addRelationship(
					$workId,
					isset( $post['mangatica_relation_a'] ) ? (string) $post['mangatica_relation_a'] : '',
					isset( $post['mangatica_relation_b'] ) ? (string) $post['mangatica_relation_b'] : '',
					isset( $post['mangatica_relation_text'] ) ? (string) $post['mangatica_relation_text'] : '',
					isset( $post['mangatica_relation_notes'] ) ? (string) $post['mangatica_relation_notes'] : ''
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'relation_added', $extra );
				return;
			case 'add_growth':
				$result = Continuity::addGrowth(
					$workId,
					isset( $post['mangatica_growth_character'] ) ? (string) $post['mangatica_growth_character'] : '',
					isset( $post['mangatica_growth_description'] ) ? (string) $post['mangatica_growth_description'] : '',
					isset( $post['mangatica_growth_episode'] ) ? (int) $post['mangatica_growth_episode'] : 0
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'growth_added', $extra );
				return;
			case 'save_world':
				$result = Continuity::saveWorld(
					$workId,
					array(
						'rules'     => isset( $post['mangatica_world_rules'] ) ? (string) $post['mangatica_world_rules'] : '',
						'locations' => isset( $post['mangatica_world_locations'] ) ? (string) $post['mangatica_world_locations'] : '',
						'notes'     => isset( $post['mangatica_world_notes'] ) ? (string) $post['mangatica_world_notes'] : '',
					)
				);
				self::redirect( is_wp_error( $result ) ? 'failed' : 'world_saved', $extra );
				return;
		}
		self::redirect( 'failed', $extra );
	}

	/**
	 * AI 漫画家プロフィールの保存（admin-post）。
	 *
	 * @return void
	 */
	public static function handlePersona(): void {
		self::guard( self::CAP_EDIT, self::ACTION_PERSONA );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$workId = isset( $_POST['mangatica_work_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_work_id'] ) ) : 0;
		$extra  = array(
			self::QUERY_TAB  => 'persona',
			self::QUERY_WORK => $workId,
		);
		if ( $workId <= 0 ) {
			self::redirect( 'work_missing', $extra );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$post   = wp_unslash( $_POST );
		$result = Persona::save(
			$workId,
			array(
				'pen_name'    => isset( $post['mangatica_persona_pen_name'] ) ? (string) $post['mangatica_persona_pen_name'] : '',
				'personality' => isset( $post['mangatica_persona_personality'] ) ? (string) $post['mangatica_persona_personality'] : '',
				'tendencies'  => isset( $post['mangatica_persona_tendencies'] ) ? (string) $post['mangatica_persona_tendencies'] : '',
				'profile'     => isset( $post['mangatica_persona_profile'] ) ? (string) $post['mangatica_persona_profile'] : '',
			)
		);
		self::redirect( is_wp_error( $result ) ? 'failed' : 'persona_saved', $extra );
	}

	/**
	 * ネタ帳の操作（却下・復帰・補充）（admin-post）。
	 *
	 * @return void
	 */
	public static function handleIdeas(): void {
		self::guard( self::CAP_GENERATE, self::ACTION_IDEAS );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$workId = isset( $_POST['mangatica_work_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_work_id'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$op    = isset( $_POST['mangatica_op'] ) ? sanitize_key( wp_unslash( (string) $_POST['mangatica_op'] ) ) : '';
		$extra = array(
			self::QUERY_TAB  => 'ideas',
			self::QUERY_WORK => $workId,
		);
		if ( $workId <= 0 ) {
			self::redirect( 'work_missing', $extra );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$ideaId = isset( $_POST['mangatica_idea_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_idea_id'] ) ) : 0;

		switch ( $op ) {
			case 'reject':
				$result = IdeaBoard::reject( $workId, $ideaId );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'idea_rejected', $extra );
				return;
			case 'restore':
				$result = IdeaBoard::restore( $workId, $ideaId );
				self::redirect( is_wp_error( $result ) ? 'failed' : 'idea_restored', $extra );
				return;
			case 'expand':
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
				$request = isset( $_POST['mangatica_idea_request'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['mangatica_idea_request'] ) ) : '';
				$result  = JobQueue::enqueueIdeas( $workId, '' !== $request ? array( 'request' => $request ) : array() );
				if ( is_wp_error( $result ) ) {
					self::redirect( 'capability_denied' === $result->get_error_code() ? 'license_inactive' : 'failed', $extra );
					return;
				}
				self::redirect( 'ideas_queued', $extra );
				return;
		}
		self::redirect( 'failed', $extra );
	}

	/**
	 * 脚本の評価・修正提案のキュー登録（admin-post）。
	 *
	 * @return void
	 */
	public static function handleScript(): void {
		self::guard( self::CAP_GENERATE, self::ACTION_SCRIPT );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() で nonce を検証済み。
		$episodeId = isset( $_POST['mangatica_episode_id'] ) ? absint( wp_unslash( (string) $_POST['mangatica_episode_id'] ) ) : 0;
		$episode   = $episodeId > 0 ? EpisodeRepository::get( $episodeId ) : null;
		$workId    = $episode ? (int) $episode['work_id'] : 0;
		$extra     = array(
			self::QUERY_TAB  => 'recall',
			self::QUERY_WORK => $workId,
		);
		if ( $episodeId <= 0 || ! $episode ) {
			self::redirect( 'failed', $extra );
		}
		$result = JobQueue::enqueueScriptReview( $episodeId );
		if ( is_wp_error( $result ) ) {
			self::redirect( 'capability_denied' === $result->get_error_code() ? 'license_inactive' : 'failed', $extra );
			return;
		}
		self::redirect( 'review_queued', $extra );
	}

	/**
	 * 権限と nonce を検証する。
	 *
	 * @param string $capability ケイパビリティ。
	 * @param string $action     アクション名。
	 * @return void
	 */
	private static function guard( string $capability, string $action ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'この操作を行う権限がありません。', 'mangatica-creative' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * 画面へ戻る。
	 *
	 * @param string $notice 通知コード。
	 * @param array  $extra  追加のクエリ引数（タブ・作品等）。
	 * @return void
	 */
	private static function redirect( string $notice, array $extra = array() ): void {
		$url = add_query_arg(
			array_merge(
				array(
					'page'             => self::PAGE_SLUG,
					'mangatica_notice' => $notice,
				),
				$extra
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * タブの一覧（キー => ラベル）。
	 *
	 * @return array<string,string>
	 */
	public static function tabs(): array {
		return array(
			'license'    => __( 'ライセンス', 'mangatica-creative' ),
			'longform'   => __( '長編', 'mangatica-creative' ),
			'continuity' => __( '継続性', 'mangatica-creative' ),
			'persona'    => __( 'AI漫画家', 'mangatica-creative' ),
			'ideas'      => __( 'ネタ帳', 'mangatica-creative' ),
			'recall'     => __( '記憶・脚本', 'mangatica-creative' ),
		);
	}

	/**
	 * 表示するタブを返す（`mangatica_tab` GET 引数）。
	 *
	 * @return string
	 */
	private static function activeTab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示するタブの指定のみ。
		$tab  = isset( $_GET[ self::QUERY_TAB ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::QUERY_TAB ] ) ) : 'license';
		$tabs = self::tabs();
		return isset( $tabs[ $tab ] ) ? $tab : 'license';
	}

	/**
	 * 画面の URL を組み立てる。
	 *
	 * @param array $args クエリ引数。
	 * @return string
	 */
	private static function pageUrl( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::PAGE_SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * 通知コードをメッセージへ変換する。
	 *
	 * @param string $key 通知コード。
	 * @return string
	 */
	private static function notice( string $key ): string {
		$messages = array(
			'saved'              => __( 'ライセンスキーを保存して検証しました。', 'mangatica-creative' ),
			'cleared'            => __( 'ライセンスキーを削除しました。', 'mangatica-creative' ),
			'refreshed'          => __( 'ライセンスを再検証しました。', 'mangatica-creative' ),
			'settings_saved'     => __( '設定を保存しました。', 'mangatica-creative' ),
			'work_missing'       => __( '対象の作品を選択してください。', 'mangatica-creative' ),
			'failed'             => __( '操作を完了できませんでした。入力内容を確認してください。', 'mangatica-creative' ),
			'arc_added'          => __( '章を追加しました。', 'mangatica-creative' ),
			'arc_removed'        => __( '章を削除しました。', 'mangatica-creative' ),
			'plan_added'         => __( '将来予定を追加しました。', 'mangatica-creative' ),
			'plan_confirmed'     => __( '将来予定を確定した出来事へ移しました。', 'mangatica-creative' ),
			'event_added'        => __( '確定した出来事を追加しました。', 'mangatica-creative' ),
			'guard_saved'        => __( '前話の順序ガードを保存しました。', 'mangatica-creative' ),
			'foreshadow_added'   => __( '伏線を追加しました。', 'mangatica-creative' ),
			'foreshadow_updated' => __( '伏線の状態を変更しました。', 'mangatica-creative' ),
			'foreshadow_removed' => __( '伏線を削除しました。', 'mangatica-creative' ),
			'relation_added'     => __( '人物関係を追加しました。', 'mangatica-creative' ),
			'growth_added'       => __( '人物の成長を追加しました。', 'mangatica-creative' ),
			'world_saved'        => __( '世界観を保存しました。', 'mangatica-creative' ),
			'persona_saved'      => __( 'AI 漫画家プロフィールを保存しました。', 'mangatica-creative' ),
			'idea_rejected'      => __( 'ネタを却下しました。', 'mangatica-creative' ),
			'idea_restored'      => __( 'ネタを候補へ戻しました。', 'mangatica-creative' ),
			'ideas_queued'       => __( 'ネタの補充をキューへ登録しました。', 'mangatica-creative' ),
			'review_queued'      => __( '脚本の評価・修正提案をキューへ登録しました。', 'mangatica-creative' ),
			'license_inactive'   => __( 'Creative のライセンスが有効ではありません（期限切れまたは未認証）。', 'mangatica-creative' ),
		);
		return isset( $messages[ $key ] ) ? $messages[ $key ] : '';
	}

	/**
	 * ライセンス状態の日本語ラベル。
	 *
	 * @param string $state 状態コード。
	 * @return string
	 */
	private static function stateLabel( string $state ): string {
		switch ( $state ) {
			case Status::STATE_ACTIVE:
				return __( '有効', 'mangatica-creative' );
			case Status::STATE_EXPIRED:
				return __( '期限切れ', 'mangatica-creative' );
			case Status::STATE_MISMATCH:
				return __( '製品不一致（Creative 用のライセンスではありません）', 'mangatica-creative' );
			case Status::STATE_UNVERIFIED:
				return __( '期限を確認できません', 'mangatica-creative' );
			case Status::STATE_NONE:
				return __( '未設定', 'mangatica-creative' );
		}
		return $state;
	}

	/**
	 * 伏線の状態ラベル。
	 *
	 * @param string $status 状態コード。
	 * @return string
	 */
	private static function foreshadowStatusLabel( string $status ): string {
		switch ( $status ) {
			case Continuity::FORESHADOW_PLANNED:
				return __( '予定', 'mangatica-creative' );
			case Continuity::FORESHADOW_PLANTED:
				return __( '設置済み', 'mangatica-creative' );
			case Continuity::FORESHADOW_RESOLVED:
				return __( '回収済み', 'mangatica-creative' );
			case Continuity::FORESHADOW_DROPPED:
				return __( '断念', 'mangatica-creative' );
		}
		return $status;
	}

	/**
	 * UNIX 時刻を表示用に整形する。
	 *
	 * @param int $timestamp UNIX 時刻。
	 * @return string
	 */
	private static function formatTime( int $timestamp ): string {
		if ( $timestamp <= 0 ) {
			return __( 'なし', 'mangatica-creative' );
		}
		return (string) wp_date( 'Y-m-d H:i:s', $timestamp );
	}

	/**
	 * テンプレートへ渡すモデルを組み立てる（値はここでエスケープする）。
	 *
	 * @return array
	 */
	private static function model(): array {
		$base = self::baseModel();

		return array_merge( $base, self::storyModel( (int) $base['work_id'], (bool) $base['can_edit'] ) );
	}

	/**
	 * 画面共通（見出し・タブ・作品・ライセンス・nonce）のモデルを組み立てる。
	 *
	 * @return array
	 */
	private static function baseModel(): array {
		$summary   = Capabilities::summary();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 表示用の通知コードのみ。
		$noticeKey = isset( $_GET['mangatica_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['mangatica_notice'] ) ) : '';
		$activeTab = self::activeTab();

		$works = WorkRepository::listAll( 20 );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 対象作品の選択のみ。
		$workId = isset( $_GET[ self::QUERY_WORK ] ) ? absint( wp_unslash( (string) $_GET[ self::QUERY_WORK ] ) ) : 0;
		if ( $workId <= 0 && ! empty( $works ) ) {
			$workId = (int) $works[0]['id'];
		}
		$work = $workId > 0 ? WorkRepository::get( $workId ) : null;
		if ( ! $work ) {
			$workId = 0;
		}

		$tabs = array();
		foreach ( self::tabs() as $key => $label ) {
			$tabs[] = array(
				'key'    => esc_attr( $key ),
				'label'  => esc_html( $label ),
				'active' => $key === $activeTab,
				'url'    => esc_url( self::pageUrl( array( self::QUERY_TAB => $key, self::QUERY_WORK => $workId ) ) ),
			);
		}

		return array(
			'page_title'        => esc_html__( 'Mangatica Creative', 'mangatica-creative' ),
			'page_desc'         => esc_html__( 'Creative の長編設計・継続性・AI 漫画家・ネタ帳・記憶検索を管理します。AI 工程の利用には Creative のライセンスキーが必要です。', 'mangatica-creative' ),
			'notice'            => esc_html( self::notice( $noticeKey ) ),
			'tabs'              => $tabs,
			'active_tab'        => esc_attr( $activeTab ),
			'form_action'       => esc_url( admin_url( 'admin-post.php' ) ),
			'works'             => self::worksModel( $works, $workId, $activeTab ),
			'has_works'         => ! empty( $works ),
			'work_id'           => $workId,
			'work_name'         => esc_html( $work ? (string) $work['name'] : '' ),
			'can_edit'          => current_user_can( self::CAP_EDIT ),
			'can_generate'      => current_user_can( self::CAP_GENERATE ),
			'has_license'       => (bool) $summary['has_license'],
			'license'           => esc_html( $summary['license'] ),
			'state'             => esc_attr( $summary['state'] ),
			'state_label'       => esc_html( self::stateLabel( $summary['state'] ) ),
			'product'           => esc_html( '' !== $summary['product'] ? $summary['product'] : __( 'なし', 'mangatica-creative' ) ),
			'expires_at'        => esc_html( null !== $summary['expires_at'] ? $summary['expires_at'] : __( 'なし', 'mangatica-creative' ) ),
			'verified_at'       => esc_html( self::formatTime( (int) $summary['verified_at'] ) ),
			'attempted_at'      => esc_html( self::formatTime( (int) $summary['attempted_at'] ) ),
			'last_error'        => esc_html( $summary['last_error'] ),
			'has_error'         => '' !== $summary['last_error'],
			'field_name'        => esc_attr( 'mangatica_license_key' ),
			'action_save'       => esc_attr( self::ACTION_SAVE ),
			'action_refresh'    => esc_attr( self::ACTION_REFRESH ),
			'action_settings'   => esc_attr( self::ACTION_SETTINGS ),
			'action_longform'   => esc_attr( self::ACTION_LONGFORM ),
			'action_continuity' => esc_attr( self::ACTION_CONTINUITY ),
			'action_persona'    => esc_attr( self::ACTION_PERSONA ),
			'action_ideas'      => esc_attr( self::ACTION_IDEAS ),
			'action_script'     => esc_attr( self::ACTION_SCRIPT ),
			'nonce_save'        => esc_attr( wp_create_nonce( self::ACTION_SAVE ) ),
			'nonce_refresh'     => esc_attr( wp_create_nonce( self::ACTION_REFRESH ) ),
			'nonce_settings'    => esc_attr( wp_create_nonce( self::ACTION_SETTINGS ) ),
			'nonce_longform'    => esc_attr( wp_create_nonce( self::ACTION_LONGFORM ) ),
			'nonce_continuity'  => esc_attr( wp_create_nonce( self::ACTION_CONTINUITY ) ),
			'nonce_persona'     => esc_attr( wp_create_nonce( self::ACTION_PERSONA ) ),
			'nonce_ideas'       => esc_attr( wp_create_nonce( self::ACTION_IDEAS ) ),
			'nonce_script'      => esc_attr( wp_create_nonce( self::ACTION_SCRIPT ) ),
		);
	}

	/**
	 * 作品単位（長編・継続性・AI漫画家・ネタ帳・記憶・脚本）のモデルを組み立てる。
	 *
	 * @param int  $workId  作品 ID。
	 * @param bool $canEdit 編集権限があるか。
	 * @return array
	 */
	private static function storyModel( int $workId, bool $canEdit ): array {
		$data       = $workId > 0 ? CreativeStore::get( $workId ) : CreativeStore::defaults();
		$persona    = $workId > 0 ? Persona::get( $workId ) : Persona::defaults();
		$candidates = $workId > 0 ? IdeaBoard::candidates( $workId, 20 ) : array();
		$rejected   = $workId > 0 ? IdeaBoard::rejected( $workId, 20 ) : array();
		$episodes   = $workId > 0 ? self::episodeRows( $workId ) : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 記憶検索の語のみ。
		$query      = isset( $_GET[ self::QUERY_QUERY ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ self::QUERY_QUERY ] ) ) : '';
		$recall     = ( $workId > 0 && $canEdit && '' !== trim( $query ) ) ? self::recallRows( $workId, $query ) : array();

		return array(
			// 長編（EXT-C01）。
			'arcs'                 => self::arcRows( $data ),
			'future_plans'         => self::planRows( $data ),
			'confirmed_events'     => self::eventRows( $data ),
			'has_arcs'             => ! empty( $data['arcs'] ),
			'has_future_plans'     => ! empty( $data['future_plans'] ),
			'has_events'           => ! empty( $data['confirmed_events'] ),
			'arc_statuses'         => self::statusOptions(
				array(
					LongformPlan::STATUS_PLANNED   => __( '将来予定', 'mangatica-creative' ),
					LongformPlan::STATUS_CONFIRMED => __( '確定', 'mangatica-creative' ),
				)
			),
			'order_guard_checked'  => ! empty( $data['order_guard'] ) ? ' checked="checked"' : '',
			// 継続性（EXT-C02）。
			'foreshadowing'        => self::foreshadowRows( $data ),
			'has_foreshadowing'    => ! empty( $data['foreshadowing'] ),
			'relationships'        => self::relationRows( $data ),
			'has_relationships'    => ! empty( $data['relationships'] ),
			'growth'               => self::growthRows( $data ),
			'has_growth'           => ! empty( $data['growth'] ),
			'foreshadow_statuses'  => self::statusOptions(
				array(
					Continuity::FORESHADOW_PLANNED  => __( '予定', 'mangatica-creative' ),
					Continuity::FORESHADOW_PLANTED  => __( '設置済み', 'mangatica-creative' ),
					Continuity::FORESHADOW_RESOLVED => __( '回収済み', 'mangatica-creative' ),
					Continuity::FORESHADOW_DROPPED  => __( '断念', 'mangatica-creative' ),
				)
			),
			'world_rules'          => esc_textarea( implode( "\n", $data['world']['rules'] ) ),
			'world_locations'      => esc_textarea( implode( "\n", $data['world']['locations'] ) ),
			'world_notes'          => esc_textarea( (string) $data['world']['notes'] ),
			// AI 漫画家（EXT-C03）。
			'persona_pen_name'     => esc_attr( (string) $persona['pen_name'] ),
			'persona_personality'  => esc_textarea( (string) $persona['personality'] ),
			'persona_tendencies'   => esc_textarea( implode( "\n", is_array( $persona['tendencies'] ) ? $persona['tendencies'] : array() ) ),
			'persona_profile'      => esc_textarea( (string) $persona['profile'] ),
			'persona_prompt_text'  => esc_textarea( $workId > 0 ? Persona::promptText( $workId ) : '' ),
			// ネタ帳（EXT-C04）。
			'candidate_ideas'      => self::ideaRows( $candidates ),
			'rejected_ideas'       => self::ideaRows( $rejected ),
			'has_candidates'       => ! empty( $candidates ),
			'has_rejected'         => ! empty( $rejected ),
			'idea_count'           => (int) Settings::ideaCount(),
			'idea_count_max'       => (int) Settings::MAX_IDEA_COUNT,
			// 記憶・脚本（EXT-C05）。
			'recall_query'         => esc_attr( $query ),
			'recall_results'       => $recall,
			'has_recall_results'   => ! empty( $recall ),
			'recall_searched'      => '' !== trim( $query ),
			'recall_episodes'      => $episodes,
			'has_episodes'         => ! empty( $episodes ),
		);
	}

	/**
	 * 作品セレクタの行を返す。
	 *
	 * @param array  $works     作品行。
	 * @param int    $workId    選択中の作品 ID。
	 * @param string $activeTab 表示中のタブ。
	 * @return array[]
	 */
	private static function worksModel( array $works, int $workId, string $activeTab ): array {
		$rows = array();
		foreach ( $works as $work ) {
			$id     = (int) $work['id'];
			$rows[] = array(
				'id'     => $id,
				'name'   => esc_html( (string) $work['name'] ),
				'active' => $id === $workId,
				'url'    => esc_url( self::pageUrl( array( self::QUERY_TAB => $activeTab, self::QUERY_WORK => $id ) ) ),
			);
		}
		return $rows;
	}

	/**
	 * 章の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function arcRows( array $data ): array {
		$rows = array();
		foreach ( $data['arcs'] as $arc ) {
			$episodes = isset( $arc['episodes'] ) && is_array( $arc['episodes'] ) ? implode( ', ', array_map( 'intval', $arc['episodes'] ) ) : '';
			$rows[]   = array(
				'id'           => (int) ( $arc['id'] ?? 0 ),
				'title'        => esc_html( (string) ( $arc['title'] ?? '' ) ),
				'summary'      => esc_html( (string) ( $arc['summary'] ?? '' ) ),
				'status'       => esc_html( self::arcStatusLabel( (string) ( $arc['status'] ?? '' ) ) ),
				'episodes'     => esc_html( '' !== $episodes ? $episodes : __( '未指定', 'mangatica-creative' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 将来予定の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function planRows( array $data ): array {
		$rows = array();
		foreach ( $data['future_plans'] as $plan ) {
			$rows[] = array(
				'id'   => (int) ( $plan['id'] ?? 0 ),
				'text' => esc_html( (string) ( $plan['text'] ?? '' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 確定した出来事の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function eventRows( array $data ): array {
		$rows = array();
		foreach ( $data['confirmed_events'] as $event ) {
			$episode = (int) ( $event['episode'] ?? 0 );
			$rows[]  = array(
				'id'      => (int) ( $event['id'] ?? 0 ),
				'episode' => $episode > 0 ? esc_html( sprintf( __( '第%d話', 'mangatica-creative' ), $episode ) ) : esc_html__( '話数未指定', 'mangatica-creative' ),
				'text'    => esc_html( (string) ( $event['text'] ?? '' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 伏線の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function foreshadowRows( array $data ): array {
		$rows = array();
		foreach ( $data['foreshadowing'] as $row ) {
			$planted = (int) ( $row['planted_in'] ?? 0 );
			$payoff  = (int) ( $row['payoff_in'] ?? 0 );
			$rows[]  = array(
				'id'           => (int) ( $row['id'] ?? 0 ),
				'label'        => esc_html( (string) ( $row['label'] ?? '' ) ),
				'status'       => esc_html( self::foreshadowStatusLabel( (string) ( $row['status'] ?? '' ) ) ),
				'status_value' => esc_attr( (string) ( $row['status'] ?? '' ) ),
				'planted_in'   => $planted > 0 ? esc_html( sprintf( __( '第%d話', 'mangatica-creative' ), $planted ) ) : esc_html( '—' ),
				'payoff_in'    => $payoff > 0 ? esc_html( sprintf( __( '第%d話', 'mangatica-creative' ), $payoff ) ) : esc_html( '—' ),
				'notes'        => esc_html( (string) ( $row['notes'] ?? '' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 章の状態ラベル。
	 *
	 * @param string $status 状態コード。
	 * @return string
	 */
	private static function arcStatusLabel( string $status ): string {
		if ( LongformPlan::STATUS_CONFIRMED === $status ) {
			return __( '確定', 'mangatica-creative' );
		}
		return __( '将来予定', 'mangatica-creative' );
	}

	/**
	 * 人物関係の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function relationRows( array $data ): array {
		$rows = array();
		foreach ( $data['relationships'] as $row ) {
			$rows[] = array(
				'id'       => (int) ( $row['id'] ?? 0 ),
				'a'        => esc_html( (string) ( $row['a'] ?? '' ) ),
				'b'        => esc_html( (string) ( $row['b'] ?? '' ) ),
				'relation' => esc_html( (string) ( $row['relation'] ?? '' ) ),
				'notes'    => esc_html( (string) ( $row['notes'] ?? '' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 人物の成長の行を返す。
	 *
	 * @param array $data Creative データ。
	 * @return array[]
	 */
	private static function growthRows( array $data ): array {
		$rows = array();
		foreach ( $data['growth'] as $row ) {
			$episode = (int) ( $row['episode'] ?? 0 );
			$rows[]  = array(
				'id'          => (int) ( $row['id'] ?? 0 ),
				'character'   => esc_html( (string) ( $row['character'] ?? '' ) ),
				'description' => esc_html( (string) ( $row['description'] ?? '' ) ),
				'episode'     => $episode > 0 ? esc_html( sprintf( __( '第%d話', 'mangatica-creative' ), $episode ) ) : esc_html( '—' ),
			);
		}
		return $rows;
	}

	/**
	 * ネタの行を返す。
	 *
	 * @param array $ideas ネタ行。
	 * @return array[]
	 */
	private static function ideaRows( array $ideas ): array {
		$rows = array();
		foreach ( $ideas as $idea ) {
			$meta   = isset( $idea['source_data'] ) ? json_decode( (string) $idea['source_data'], true ) : array();
			$reason = is_array( $meta ) && isset( $meta['reason'] ) ? (string) $meta['reason'] : '';
			$rows[] = array(
				'id'      => (int) ( $idea['id'] ?? 0 ),
				'title'   => esc_html( (string) ( $idea['title'] ?? '' ) ),
				'content' => esc_html( (string) ( $idea['content'] ?? '' ) ),
				'reason'  => esc_html( $reason ),
				'source'  => esc_html( (string) ( $idea['source'] ?? '' ) ),
			);
		}
		return $rows;
	}

	/**
	 * 記憶検索の結果を整形する。
	 *
	 * @param int    $workId 作品 ID。
	 * @param string $query  検索語。
	 * @return array[]
	 */
	private static function recallRows( int $workId, string $query ): array {
		$rows = array();
		foreach ( MemoryRecall::search( $workId, $query, 10 ) as $item ) {
			$episode = isset( $item['episode'] ) && null !== $item['episode'] && (int) $item['episode'] > 0 ? sprintf( __( '第%d話', 'mangatica-creative' ), (int) $item['episode'] ) : '';
			$rows[]  = array(
				'type'    => esc_html( self::recallTypeLabel( (string) $item['type'] ) ),
				'title'   => esc_html( (string) $item['title'] ),
				'text'    => esc_html( (string) $item['text'] ),
				'episode' => esc_html( $episode ),
				'score'   => (int) $item['score'],
			);
		}
		return $rows;
	}

	/**
	 * 記憶検索の種類ラベル。
	 *
	 * @param string $type 種類。
	 * @return string
	 */
	private static function recallTypeLabel( string $type ): string {
		switch ( $type ) {
			case 'memory':
				return __( '記憶', 'mangatica-creative' );
			case 'idea':
				return __( 'ネタ', 'mangatica-creative' );
			case 'episode':
				return __( 'エピソード', 'mangatica-creative' );
			case 'confirmed_event':
				return __( '確定した出来事', 'mangatica-creative' );
		}
		return $type;
	}

	/**
	 * 脚本評価の対象にするエピソードの行を返す。
	 *
	 * @param int $workId 作品 ID。
	 * @return array[]
	 */
	private static function episodeRows( int $workId ): array {
		$rows = array();
		foreach ( EpisodeRepository::listByWork( $workId, 10 ) as $episode ) {
			$script  = EpisodeRepository::decodeField( $episode, 'script' );
			$state   = ProductionState::get( $episode );
			$review  = isset( $state['creative']['script_review'] ) && is_array( $state['creative']['script_review'] ) ? $state['creative']['script_review'] : array();
			$summary = isset( $review['summary'] ) ? (string) $review['summary'] : '';
			$rows[]  = array(
				'id'             => (int) $episode['id'],
				'label'          => esc_html( sprintf( __( '第%d話 %s', 'mangatica-creative' ), (int) $episode['episode_number'], (string) $episode['title'] ) ),
				'has_script'     => ! empty( $script['panels'] ),
				'has_review'     => ! empty( $review ),
				'review_score'   => isset( $review['score'] ) ? (int) $review['score'] : 0,
				'review_summary' => esc_html( $summary ),
				'checked_at'     => esc_html( isset( $review['checked_at'] ) ? (string) $review['checked_at'] : '' ),
			);
		}
		return $rows;
	}

	/**
	 * 選択肢（value / label）の配列を作る。
	 *
	 * @param array<string,string> $map 値 => ラベル。
	 * @return array[]
	 */
	private static function statusOptions( array $map ): array {
		$options = array();
		foreach ( $map as $value => $label ) {
			$options[] = array(
				'value' => esc_attr( (string) $value ),
				'label' => esc_html( (string) $label ),
			);
		}
		return $options;
	}
}
