<?php
/**
 * Google Calendar API client.
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class UCE_Calendar_API
 */
class UCE_Calendar_API {

	const API_BASE = 'https://www.googleapis.com/calendar/v3';

	/**
	 * Fetch upcoming events from Google Calendar.
	 *
	 * @param string $api_key      Google API key.
	 * @param string $calendar_id  Calendar ID.
	 * @param int    $days_ahead   Look-ahead window in days.
	 * @param int    $count        Max events.
	 * @return array{success:bool,events?:array,error?:string}
	 */
	public static function fetch_events( $api_key, $calendar_id, $days_ahead, $count ) {
		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Google API key is not configured.', 'upcoming-calendar-events' ),
			);
		}

		if ( empty( $calendar_id ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Google Calendar ID is required.', 'upcoming-calendar-events' ),
			);
		}

		// RFC3339 in UTC with "Z" suffix — avoid gmdate( 'c' ) "+00:00" offsets; "+" breaks in query strings.
		$time_min = gmdate( 'Y-m-d\TH:i:s\Z' );
		$time_max = gmdate( 'Y-m-d\TH:i:s\Z', strtotime( '+' . (int) $days_ahead . ' days' ) );

		$url = add_query_arg(
			array(
				'key'          => $api_key,
				'timeMin'      => $time_min,
				'timeMax'      => $time_max,
				'maxResults'   => max( 1, (int) $count ),
				'singleEvents' => 'true',
				'orderBy'      => 'startTime',
			),
			self::API_BASE . '/calendars/' . rawurlencode( $calendar_id ) . '/events'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $body['error']['message'] )
				? $body['error']['message']
				: __( 'Unable to fetch calendar events.', 'upcoming-calendar-events' );

			return array(
				'success' => false,
				'error'   => $message,
			);
		}

		$events = array();
		$items  = isset( $body['items'] ) && is_array( $body['items'] ) ? $body['items'] : array();

		foreach ( $items as $item ) {
			$events[] = self::normalize_event( $item );
		}

		return array(
			'success' => true,
			'events'  => $events,
		);
	}

	/**
	 * Validate API key with a lightweight Google request.
	 *
	 * @param string $api_key Google API key.
	 * @return array{success:bool,message:string}
	 */
	public static function validate_api_key( $api_key ) {
		if ( empty( $api_key ) ) {
			return array(
				'success' => false,
				'message' => __( 'Please enter a Google API key.', 'upcoming-calendar-events' ),
			);
		}

		$url = add_query_arg(
			array(
				'key'        => $api_key,
				'maxResults' => 1,
			),
			self::API_BASE . '/calendars/primary/events'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 400 === $code && isset( $body['error']['message'] ) ) {
			$msg = $body['error']['message'];
			if ( false !== stripos( $msg, 'API key' ) ) {
				return array(
					'success' => false,
					'message' => $msg,
				);
			}
		}

		// 200, 403, 404 still indicate the key itself is syntactically accepted by Google.
		return array(
			'success' => true,
			'message' => __( 'API key validated successfully.', 'upcoming-calendar-events' ),
		);
	}

	/**
	 * Normalize a Google event item for front-end use.
	 *
	 * @param array $item Raw API item.
	 * @return array
	 */
	private static function normalize_event( $item ) {
		$start = isset( $item['start']['dateTime'] ) ? $item['start']['dateTime'] : ( $item['start']['date'] ?? '' );
		$end   = isset( $item['end']['dateTime'] ) ? $item['end']['dateTime'] : ( $item['end']['date'] ?? '' );

		$all_day = empty( $item['start']['dateTime'] );

		return array(
			'id'          => $item['id'] ?? '',
			'title'       => $item['summary'] ?? __( '(No title)', 'upcoming-calendar-events' ),
			'description' => $item['description'] ?? '',
			'location'    => $item['location'] ?? '',
			'start'       => $start,
			'end'         => $end,
			'all_day'     => $all_day,
			'html_link'   => $item['htmlLink'] ?? '',
		);
	}
}
