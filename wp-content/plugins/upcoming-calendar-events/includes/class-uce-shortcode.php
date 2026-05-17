<?php
/**
 * Shortcode registration and markup shell for Ajax loading.
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class UCE_Shortcode
 */
class UCE_Shortcode {

	const TAG = 'upcoming_events';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register front-end assets (enqueued when shortcode is used).
	 */
	public static function register_assets() {
		wp_register_style(
			'uce-frontend',
			UCE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			UCE_VERSION
		);

		wp_register_script(
			'uce-frontend',
			UCE_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			UCE_VERSION,
			true
		);

		wp_localize_script(
			'uce-frontend',
			'uceData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'uce_fetch_events' ),
				'i18n'    => array(
					'loading'  => __( 'Loading events…', 'upcoming-calendar-events' ),
					'noEvents' => __( 'No upcoming events found.', 'upcoming-calendar-events' ),
					'error'    => __( 'Unable to load events. Please try again later.', 'upcoming-calendar-events' ),
				),
			)
		);
	}

	/**
	 * Render shortcode container; events load via Ajax.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$settings = UCE_Settings::get_settings();
		$atts     = shortcode_atts(
			array(
				'count'              => (string) $settings['default_event_count'],
				'days_ahead'         => '',
				'show_description'   => 'false',
				'google_calendar_id' => '',
			),
			$atts,
			self::TAG
		);

		$errors = array();

		if ( '' === $atts['days_ahead'] || ! is_numeric( $atts['days_ahead'] ) ) {
			$errors[] = __( 'The days_ahead attribute is required and must be numeric.', 'upcoming-calendar-events' );
		}

		if ( '' === trim( $atts['google_calendar_id'] ) ) {
			$errors[] = __( 'The google_calendar_id attribute is required.', 'upcoming-calendar-events' );
		}

		if ( ! empty( $errors ) ) {
			return self::render_notice( implode( ' ', $errors ), 'uce-events--error' );
		}

		$count            = max( 1, (int) $atts['count'] );
		$days_ahead       = max( 1, (int) $atts['days_ahead'] );
		$show_description = filter_var( $atts['show_description'], FILTER_VALIDATE_BOOLEAN );
		$calendar_id      = sanitize_text_field( $atts['google_calendar_id'] );

		wp_enqueue_style( 'uce-frontend' );
		wp_enqueue_script( 'uce-frontend' );

		$instance_id = 'uce-' . wp_unique_id();

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="uce-events"
			data-count="<?php echo esc_attr( (string) $count ); ?>"
			data-days-ahead="<?php echo esc_attr( (string) $days_ahead ); ?>"
			data-show-description="<?php echo esc_attr( $show_description ? '1' : '0' ); ?>"
			data-calendar-id="<?php echo esc_attr( $calendar_id ); ?>"
			aria-label="<?php esc_attr_e( 'Upcoming calendar events', 'upcoming-calendar-events' ); ?>"
		>
			<p class="uce-events__status" role="status"><?php esc_html_e( 'Loading events…', 'upcoming-calendar-events' ); ?></p>
			<div class="uce-events__list" hidden></div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render a front-end notice block.
	 *
	 * @param string $message Message text.
	 * @param string $class   Extra BEM modifier class.
	 * @return string
	 */
	public static function render_notice( $message, $class = '' ) {
		return sprintf(
			'<div class="uce-events %1$s" role="alert"><p class="uce-events__message">%2$s</p></div>',
			esc_attr( $class ),
			esc_html( $message )
		);
	}
}
