<?php
/**
 * Runs when the plugin is deleted under Plugins (Deactivate, then Delete;
 * not on deactivation alone or on an update): removes the animations, their
 * settings and the update checker's stored state. Images stay in the media
 * library, where other content may use them.
 *
 * @package WP_Animated_Image
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

( function () {
	$uninstall_site = function () {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'wpai_animation' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup.
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true ); // Also removes the _wpai_settings meta.
		}
	};

	if ( is_multisite() ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
			switch_to_blog( $site_id );
			$uninstall_site();
			restore_current_blog();
		}
	} else {
		$uninstall_site();
	}

	// Last update check (Plugin Update Checker).
	delete_site_option( 'external_updates-wp-animated-image' );
} )();

// Tells the centre that the plugin is gone (beacon/README.md).
require_once __DIR__ . '/beacon/load.php';
Relevant_Beacon_Loader::uninstall( 'wp-animated-image' );
