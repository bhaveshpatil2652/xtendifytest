<?php
/**
 * Ajax handlers for front-end event loading.
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class UCE_Ajax
 */
class UCE_Ajax {

	const ACTION = 'uce_get_events';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Handle Ajax request to fetch and render events.
	 */
	public static function handle() {
		check_ajax_referer( 'uce_fetch_events', 'nonce' );

		$calendar_id      = isset( $_POST['calendar_id'] ) ? sanitize_text_field( wp_unslash( $_POST['calendar_id'] ) ) : '';
		$days_ahead       = isset( $_POST['days_ahead'] ) ? (int) $_POST['days_ahead'] : 0;
		$count            = isset( $_POST['count'] ) ? (int) $_POST['count'] : 0;
		$show_description = ! empty( $_POST['show_description'] ) && '1' === (string) $_POST['show_description'];

		if ( empty( $calendar_id ) || $days_ahead < 1 || $count < 1 ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid request parameters.', 'upcoming-calendar-events' ) ),
				400
			);
		}

		$settings = UCE_Settings::get_settings();
		$api_key  = $settings['google_api_key'];
		$cache_key = UCE_Cache::build_key( $calendar_id, $days_ahead, $count );
		$cached    = UCE_Cache::get( $cache_key );

		if ( false !== $cached && isset( $cached['success'] ) ) {
			self::respond( $cached, $show_description );
		}

		$result = UCE_Calendar_API::fetch_events( $api_key, $calendar_id, $days_ahead, $count );
		UCE_Cache::set( $cache_key, $result, (int) $settings['cache_duration'] );

		self::respond( $result, $show_description );
	}

	/**
	 * Send JSON response with rendered HTML.
	 *
	 * @param array $result           API result payload.
	 * @param bool  $show_description   Whether to include descriptions.
	 */
	private static function respond( $result, $show_description ) {
		if ( empty( $result['success'] ) ) {
			$message = isset( $result['error'] ) ? $result['error'] : __( 'Unable to load events.', 'upcoming-calendar-events' );
			wp_send_json_error( array( 'message' => $message ) );
		}

		$events = isset( $result['events'] ) && is_array( $result['events'] ) ? $result['events'] : array();
		$html   = self::render_events_html( $events, $show_description );

		wp_send_json_success(
			array(
				'html'  => $html,
				'count' => count( $events ),
			)
		);
	}

	/**
	 * Build semantic HTML for event list.
	 *
	 * @param array $events           Normalized events.
	 * @param bool  $show_description Include descriptions.
	 * @return string
	 */
	public static function render_events_html( $events, $show_description ) {
		if ( empty( $events ) ) {
			return '<p class="uce-events__empty">' . esc_html__( 'No upcoming events found.', 'upcoming-calendar-events' ) . '</p>';
		}

		$output = '<ol class="uce-events__items">';

		foreach ( $events as $event ) {
			$output .= self::render_event_item( $event, $show_description );
		}

		$output .= '</ol>';

		return $output;
	}

	/**
	 * Render a single event as an article inside a list item.
	 *
	 * @param array $event            Event data.
	 * @param bool  $show_description Include description.
	 * @return string
	 */
	private static function render_event_item( $event, $show_description ) {
		$datetime_attr = esc_attr( $event['start'] );
		$date_display  = self::format_event_datetime( $event['start'], ! empty( $event['all_day'] ) );

		$title = esc_html( $event['title'] );
		$link  = ! empty( $event['html_link'] ) ? esc_url( $event['html_link'] ) : '';

		$item  = '<li class="uce-events__item">';
		$item .= '<article class="uce-event">';

		$item .= '<time class="uce-event__datetime" datetime="' . $datetime_attr . '">' . esc_html( $date_display ) . '</time>';

		if ( $link ) {
			$item .= '<h3 class="uce-event__title"><a class="uce-event__link" href="' . $link . '">' . $title . '</a></h3>';
		} else {
			$item .= '<h3 class="uce-event__title">' . $title . '</h3>';
		}

		if ( $show_description && ! empty( $event['description'] ) ) {
			$item .= '<div class="uce-event__description">' . wp_kses_post( wpautop( $event['description'] ) ) . '</div>';
		}

		if ( ! empty( $event['location'] ) ) {
			$item .= '<p class="uce-event__location">' . esc_html( $event['location'] ) . '</p>';
		}

		$item .= '</article></li>';

		return $item;
	}

	/**
	 * Format event start for display.
	 *
	 * @param string $iso     ISO datetime or date.
	 * @param bool   $all_day All-day event flag.
	 * @return string
	 */
	private static function format_event_datetime( $iso, $all_day ) {
		if ( empty( $iso ) ) {
			return '';
		}

		$date_format = get_option( 'date_format' );

		if ( $all_day ) {
			$date_part = substr( $iso, 0, 10 );
			$dt        = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_part, wp_timezone() );

			if ( false === $dt ) {
				return $iso;
			}

			return wp_date( $date_format, $dt->getTimestamp(), $dt->getTimezone() );
		}

		try {
			$dt = new DateTimeImmutable( $iso );
		} catch ( \Exception $e ) {
			$timestamp = strtotime( $iso );

			if ( false === $timestamp ) {
				return $iso;
			}

			return wp_date( $date_format . ' ' . get_option( 'time_format' ), $timestamp );
		}

		// Use the event's own timezone so the displayed time matches Google Calendar.
		return wp_date(
			$date_format . ' ' . get_option( 'time_format' ),
			$dt->getTimestamp(),
			$dt->getTimezone()
		);
	}
}
