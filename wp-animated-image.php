<?php
/**
 * Plugin Name:       WP Animated Image
 * Plugin URI:        https://github.com/Andrusi4ka/WP-Animated-Image
 * Description:       Decorative animated images for page sections: spin, wander or both. Create animations with their own image and per-screen settings, insert them with a shortcode or the WPBakery element.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Relevant AS
 * Author URI:        https://relevant.no/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-animated-image
 * Update URI:        https://github.com/Andrusi4ka/WP-Animated-Image
 *
 * @package WP_Animated_Image
 */

// "Update URI": updates come from this plugin's GitHub releases (wpai_updates()),
// never from wordpress.org, even if a plugin there has the same folder name.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPAI_VERSION', '1.3.0' );
define( 'WPAI_REPOSITORY', 'https://github.com/Andrusi4ka/WP-Animated-Image/' );
define( 'WPAI_FILE', __FILE__ );
define( 'WPAI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPAI_URL', plugin_dir_url( __FILE__ ) );

/**
 * Version string for a plugin asset: the plugin version plus the file's
 * modification time, so browsers fetch it again whenever it changes.
 *
 * @param string $path Path relative to the plugin folder.
 * @return string
 */
function wpai_asset_version( $path ) {
	$time = @filemtime( WPAI_DIR . $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a missing file just keeps the plain version.
	return $time ? WPAI_VERSION . '.' . $time : WPAI_VERSION;
}

require_once WPAI_DIR . 'beacon/load.php';
require_once WPAI_DIR . 'includes/class-wpai-settings.php';
require_once WPAI_DIR . 'includes/class-wpai-render.php';
require_once WPAI_DIR . 'includes/class-wpai-admin.php';
require_once WPAI_DIR . 'includes/class-wpai-wpbakery.php';

// Reports to Relevant (beacon/README.md): never on the site's own pages.
Relevant_Beacon_Loader::plugin( 'wp-animated-image', __FILE__, 'WP Animated Image', 'edit_posts', 'Andrusi4ka/WP-Animated-Image' );

/**
 * Register the animation post type: one post = one animation preset.
 */
function wpai_register_post_type() {
	register_post_type(
		WPAI_Settings::POST_TYPE,
		array(
			'labels'          => array(
				'name'               => __( 'Animated images', 'wp-animated-image' ),
				'singular_name'      => __( 'Animated image', 'wp-animated-image' ),
				'menu_name'          => __( 'Animated images', 'wp-animated-image' ),
				'add_new'            => __( 'Add animation', 'wp-animated-image' ),
				'add_new_item'       => __( 'Add new animation', 'wp-animated-image' ),
				'edit_item'          => __( 'Edit animation', 'wp-animated-image' ),
				'new_item'           => __( 'New animation', 'wp-animated-image' ),
				'all_items'          => __( 'All animations', 'wp-animated-image' ),
				'search_items'       => __( 'Search animations', 'wp-animated-image' ),
				'not_found'          => __( 'No animations found.', 'wp-animated-image' ),
				'not_found_in_trash' => __( 'No animations found in Trash.', 'wp-animated-image' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 58,
			'menu_icon'       => 'dashicons-image-rotate',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'wpai_register_post_type' );

/**
 * Whether this copy of the plugin is a git working copy (a ".git" folder in
 * the plugin folder). An update replaces the whole folder, so it would wipe
 * the work in progress: such a copy is never offered updates.
 *
 * @return bool
 */
function wpai_is_working_copy() {
	/**
	 * Filters whether the plugin folder counts as a git working copy.
	 *
	 * @param bool $working_copy True when the folder holds ".git".
	 */
	return (bool) apply_filters( 'wpai_is_working_copy', file_exists( WPAI_DIR . '.git' ) );
}

/**
 * Updates from GitHub: a new release (tag "vX.Y.Z" with the
 * wp-animated-image.zip and update.json made by .github/workflows/release.yml)
 * shows up under Plugins like any other update, with "Update now" and
 * auto-updates.
 * The site reads the release's update.json (.github/update-json.php), a plain
 * file: GitHub's API allows 60 requests an hour from one server, too few for
 * many sites with many plugins on it ("HTTP status code: 403").
 * Not for a git working copy (wpai_is_working_copy()).
 */
function wpai_updates() {
	$library = WPAI_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
	// Only where WordPress looks for updates: the admin and its cron.
	if ( ( ! is_admin() && ! wp_doing_cron() ) || ! file_exists( $library ) || wpai_is_working_copy() ) {
		return;
	}
	require_once $library;

	$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( WPAI_REPOSITORY . 'releases/latest/download/update.json', WPAI_FILE, 'wp-animated-image' );
	// A file takes no questions: nothing about the site (its versions, its language) goes with the request.
	$checker->addQueryArgFilter( '__return_empty_array' );
}
add_action( 'plugins_loaded', 'wpai_updates' );

WPAI_Render::init();
WPAI_Admin::init();
WPAI_WPBakery::init();
