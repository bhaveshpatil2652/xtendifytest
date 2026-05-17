<?php
/**
 * Plugin Name:       Upcoming Calendar Events
 * Description:       Display upcoming events from a Google Calendar via shortcode.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Xtendify
 * License:           GPL-2.0-or-later
 * Text Domain:       upcoming-calendar-events
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

define( 'UCE_VERSION', '1.0.0' );
define( 'UCE_PLUGIN_FILE', __FILE__ );
define( 'UCE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UCE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once UCE_PLUGIN_DIR . 'includes/class-uce-cache.php';
require_once UCE_PLUGIN_DIR . 'includes/class-uce-calendar-api.php';
require_once UCE_PLUGIN_DIR . 'includes/class-uce-settings.php';
require_once UCE_PLUGIN_DIR . 'includes/class-uce-shortcode.php';
require_once UCE_PLUGIN_DIR . 'includes/class-uce-ajax.php';

/**
 * Bootstrap plugin components.
 */
function uce_init() {
	UCE_Settings::init();
	UCE_Shortcode::init();
	UCE_Ajax::init();
}
add_action( 'plugins_loaded', 'uce_init' );

/**
 * Flush plugin transients on deactivation.
 */
function uce_deactivate() {
	UCE_Cache::flush_all();
}
register_deactivation_hook( __FILE__, 'uce_deactivate' );
