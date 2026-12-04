<?php
/**
 * WPBakery Page Builder element that wraps the [wp_animated_image] shortcode.
 *
 * @package WP_Animated_Image
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPAI_WPBakery {

	public static function init() {
		add_action( 'vc_before_init', array( __CLASS__, 'map' ) );
	}

	public static function map() {
		if ( function_exists( 'vc_lean_map' ) ) {
			// Lean map: settings (and the animations query) load only when the editor needs them.
			vc_lean_map( WPAI_Render::SHORTCODE, array( __CLASS__, 'settings' ) );
		}
	}

	/**
	 * The "Add element" tab: Woodmart's "Theme elements" when the theme is
	 * active (as WP Swiper does), otherwise WPBakery's "Content".
	 *
	 * @return string
	 */
	private static function category() {
		if ( function_exists( 'woodmart_get_tab_title_category_for_wpb' ) ) {
			return woodmart_get_tab_title_category_for_wpb( esc_html__( 'Theme elements', 'woodmart' ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- the theme's own tab name.
		}
		return __( 'Content', 'wp-animated-image' );
	}

	/**
	 * @return array Element definition.
	 */
	public static function settings() {
		return array(
			'name'        => __( 'Animated image', 'wp-animated-image' ),
			'base'        => WPAI_Render::SHORTCODE,
			'icon'        => WPAI_URL . 'assets/images/wpbakery-icon.svg',
			'category'    => self::category(),
			'weight'      => -100,
			'description' => __( 'Decorative animated image for this row', 'wp-animated-image' ),
			'params'      => array(
				array(
					'type'        => 'dropdown',
					'heading'     => __( 'Animation', 'wp-animated-image' ),
					'param_name'  => 'id',
					'value'       => self::options(),
					'admin_label' => true,
					'description' => sprintf(
						/* translators: %s: link to the animations screen */
						__( 'Create and edit animations under %s. The image moves in the row this element is in.', 'wp-animated-image' ),
						'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . WPAI_Settings::POST_TYPE ) ) . '" target="_blank">' . esc_html__( 'Animated images', 'wp-animated-image' ) . '</a>'
					),
				),
			),
		);
	}

	/**
	 * Dropdown values: label => id.
	 *
	 * @return array
	 */
	private static function options() {
		$options = array( __( '— Choose —', 'wp-animated-image' ) => '' );
		$posts   = get_posts(
			array(
				'post_type'      => WPAI_Settings::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$title = $post->post_title ? $post->post_title : __( '(no title)', 'wp-animated-image' );
			if ( 'publish' !== $post->post_status ) {
				$title .= ' — ' . $post->post_status;
			}
			$options[ $title . ' (#' . $post->ID . ')' ] = (string) $post->ID;
		}
		return $options;
	}
}
