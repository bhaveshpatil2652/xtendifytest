<?php
/**
 * Settings page template.
 *
 * @package UpcomingCalendarEvents
 *
 * @var array  $settings    Plugin settings.
 * @var string $notice      Admin notice message.
 * @var string $notice_type Notice type slug.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap uce-settings">
	<h1><?php esc_html_e( 'Calendar Events', 'upcoming-calendar-events' ); ?></h1>

	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( 'error' === $notice_type ? 'error' : 'success' ); ?> is-dismissible">
			<p><?php echo esc_html( $notice ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="">
		<?php wp_nonce_field( 'uce_settings_action', 'uce_settings_nonce' ); ?>
		<input type="hidden" name="uce_action" value="save_validate" />

		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row">
						<label for="uce_google_api_key"><?php esc_html_e( 'Google API key', 'upcoming-calendar-events' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="uce_google_api_key"
							name="uce_google_api_key"
							class="regular-text"
							value="<?php echo esc_attr( $settings['google_api_key'] ); ?>"
							autocomplete="off"
						/>
						<p class="description">
							<?php esc_html_e( 'Create a key in Google Cloud Console with Calendar API enabled.', 'upcoming-calendar-events' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="uce_cache_duration"><?php esc_html_e( 'Cache duration (minutes)', 'upcoming-calendar-events' ); ?></label>
					</th>
					<td>
						<input
							type="number"
							id="uce_cache_duration"
							name="uce_cache_duration"
							min="1"
							step="1"
							value="<?php echo esc_attr( (string) $settings['cache_duration'] ); ?>"
						/>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="uce_default_event_count"><?php esc_html_e( 'Default number of events', 'upcoming-calendar-events' ); ?></label>
					</th>
					<td>
						<input
							type="number"
							id="uce_default_event_count"
							name="uce_default_event_count"
							min="1"
							step="1"
							value="<?php echo esc_attr( (string) $settings['default_event_count'] ); ?>"
						/>
					</td>
				</tr>
			</tbody>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary">
				<?php esc_html_e( 'Save and validate', 'upcoming-calendar-events' ); ?>
			</button>
		</p>
	</form>

	<hr />

	<h2><?php esc_html_e( 'Cache', 'upcoming-calendar-events' ); ?></h2>
	<p><?php esc_html_e( 'Clear all cached calendar responses. Cache is also cleared when settings are saved.', 'upcoming-calendar-events' ); ?></p>

	<form method="post" action="">
		<?php wp_nonce_field( 'uce_settings_action', 'uce_settings_nonce' ); ?>
		<input type="hidden" name="uce_action" value="refresh_cache" />
		<p class="submit">
			<button type="submit" class="button">
				<?php esc_html_e( 'Refresh cache', 'upcoming-calendar-events' ); ?>
			</button>
		</p>
	</form>

	<hr />

	<h2><?php esc_html_e( 'Shortcode usage', 'upcoming-calendar-events' ); ?></h2>
	<p>
		<code>[upcoming_events count="10" days_ahead="30" show_description="true" google_calendar_id="something@group.calendar.google.com"]</code>
	</p>
	<ul class="uce-settings__help">
		<li><strong>count</strong> — <?php esc_html_e( 'Optional. Number of events (defaults to setting above).', 'upcoming-calendar-events' ); ?></li>
		<li><strong>days_ahead</strong> — <?php esc_html_e( 'Required. How many days ahead to search.', 'upcoming-calendar-events' ); ?></li>
		<li><strong>show_description</strong> — <?php esc_html_e( 'Optional. true or false (default false).', 'upcoming-calendar-events' ); ?></li>
		<li><strong>google_calendar_id</strong> — <?php esc_html_e( 'Required. Your Google Calendar ID.', 'upcoming-calendar-events' ); ?></li>
	</ul>
</div>
