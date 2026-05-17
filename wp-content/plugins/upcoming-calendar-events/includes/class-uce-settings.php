<?php
/**
 * Admin settings page.
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class UCE_Settings
 */
class UCE_Settings {

	const OPTION_KEY = 'uce_settings';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'google_api_key'    => '',
			'cache_duration'    => 60,
			'default_event_count' => 5,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$stored = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );
	}

	/**
	 * Register settings submenu.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Calendar Events', 'upcoming-calendar-events' ),
			__( 'Calendar Events', 'upcoming-calendar-events' ),
			'manage_options',
			'uce-calendar-events',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handle save, validate, and cache refresh actions.
	 */
	public static function handle_actions() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( empty( $_POST['uce_action'] ) ) {
			return;
		}

		check_admin_referer( 'uce_settings_action', 'uce_settings_nonce' );

		$action = sanitize_key( wp_unslash( $_POST['uce_action'] ) );

		if ( 'refresh_cache' === $action ) {
			UCE_Cache::flush_all();
			self::redirect_with_notice( 'cache_cleared', __( 'Event cache cleared successfully.', 'upcoming-calendar-events' ) );
		}

		if ( 'save_validate' !== $action ) {
			return;
		}

		$settings = array(
			'google_api_key'      => isset( $_POST['uce_google_api_key'] )
				? sanitize_text_field( wp_unslash( $_POST['uce_google_api_key'] ) )
				: '',
			'cache_duration'      => isset( $_POST['uce_cache_duration'] )
				? max( 1, (int) $_POST['uce_cache_duration'] )
				: 60,
			'default_event_count' => isset( $_POST['uce_default_event_count'] )
				? max( 1, (int) $_POST['uce_default_event_count'] )
				: 5,
		);

		$validation = UCE_Calendar_API::validate_api_key( $settings['google_api_key'] );

		if ( ! $validation['success'] ) {
			self::redirect_with_notice( 'error', $validation['message'] );
		}

		update_option( self::OPTION_KEY, $settings );
		UCE_Cache::flush_all();

		self::redirect_with_notice( 'success', __( 'Settings saved and API key validated.', 'upcoming-calendar-events' ) );
	}

	/**
	 * Redirect back to settings with admin notice.
	 *
	 * @param string $type    Notice type slug.
	 * @param string $message Notice message.
	 */
	private static function redirect_with_notice( $type, $message ) {
		$url = add_query_arg(
			array(
				'page'       => 'uce-calendar-events',
				'uce_notice' => $type,
				'uce_msg'    => rawurlencode( $message ),
			),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Enqueue admin assets on plugin settings page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_uce-calendar-events' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'uce-admin',
			UCE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			UCE_VERSION
		);
	}

	/**
	 * Render settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get_settings();
		$notice   = '';
		$notice_type = '';

		if ( ! empty( $_GET['uce_notice'] ) && ! empty( $_GET['uce_msg'] ) ) {
			$notice_type = sanitize_key( wp_unslash( $_GET['uce_notice'] ) );
			$notice      = sanitize_text_field( rawurldecode( wp_unslash( $_GET['uce_msg'] ) ) );
		}

		include UCE_PLUGIN_DIR . 'admin/views/settings-page.php';
	}
}
