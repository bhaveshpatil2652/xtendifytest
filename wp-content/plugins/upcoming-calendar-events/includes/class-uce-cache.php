<?php
/**
 * Transient cache for Google Calendar API responses.
 *
 * @package UpcomingCalendarEvents
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class UCE_Cache
 */
class UCE_Cache {

	const TRANSIENT_PREFIX = 'uce_events_';

	/**
	 * Build a deterministic cache key from request parameters.
	 *
	 * @param string $calendar_id Google Calendar ID.
	 * @param int    $days_ahead  Days ahead window.
	 * @param int    $count       Max events.
	 * @return string
	 */
	public static function build_key( $calendar_id, $days_ahead, $count ) {
		$hash = md5( strtolower( trim( $calendar_id ) ) . '|' . (int) $days_ahead . '|' . (int) $count );
		return self::TRANSIENT_PREFIX . $hash;
	}

	/**
	 * Get cached events payload.
	 *
	 * @param string $key Cache key.
	 * @return array|false
	 */
	public static function get( $key ) {
		$cached = get_transient( $key );
		return is_array( $cached ) ? $cached : false;
	}

	/**
	 * Store events payload.
	 *
	 * @param string $key      Cache key.
	 * @param array  $payload  Events data.
	 * @param int    $minutes  TTL in minutes.
	 */
	public static function set( $key, $payload, $minutes ) {
		$minutes = max( 1, (int) $minutes );
		set_transient( $key, $payload, $minutes * MINUTE_IN_SECONDS );
	}

	/**
	 * Delete a single cache entry.
	 *
	 * @param string $key Cache key.
	 */
	public static function delete( $key ) {
		delete_transient( $key );
	}

	/**
	 * Delete all plugin transients.
	 */
	public static function flush_all() {
		global $wpdb;

		$like = $wpdb->esc_like( '_transient_' . self::TRANSIENT_PREFIX ) . '%';
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$like,
				$wpdb->esc_like( '_transient_timeout_' . self::TRANSIENT_PREFIX ) . '%'
			)
		);

		if ( empty( $rows ) ) {
			return;
		}

		foreach ( $rows as $option_name ) {
			$key = str_replace( array( '_transient_timeout_', '_transient_' ), '', $option_name );
			delete_transient( $key );
		}
	}
}
