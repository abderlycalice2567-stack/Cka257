<?php
/**
 * Uninstall: removes custom roles and scheduled tasks. Content and settings are
 * kept unless JONA_DELETE_DATA_ON_UNINSTALL is true in wp-config.php.
 *
 * @package JonaRadio
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'jona_daily_maintenance' );
foreach ( array( 'jona_station_director', 'jona_content_editor', 'jona_program_manager', 'jona_event_manager' ) as $role ) {
	remove_role( $role );
}

if ( defined( 'JONA_DELETE_DATA_ON_UNINSTALL' ) && JONA_DELETE_DATA_ON_UNINSTALL ) {
	$types = array( 'jona_program', 'jona_presenter', 'jona_schedule', 'jona_teaching', 'jona_event', 'jona_episode', 'jona_inquiry' );
	foreach ( $types as $type ) {
		$ids = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
	delete_option( 'jona_station' );
	delete_option( 'jona_core_version' );
}
