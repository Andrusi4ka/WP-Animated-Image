<?php
/**
 * Front end: the [wp_animated_image id="…"] shortcode and its assets.
 *
 * Markup: .wpai (fills the container) > .wpai__pos (anchor, offset, size,
 * opacity) > .wpai__move (wander, frontend.js) > .wpai__spin (CSS rotation) > img.
 * What CSS can do per screen comes as variables in media queries; wander and
 * clip (frontend.js) come per screen in data-wpai-screens.
 *
 * @package WP_Animated_Image
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPAI_Render {

	const SHORTCODE = 'wp_animated_image';
	const HANDLE    = 'wpai-frontend';

	/**
	 * Instances on this page: each gets an id of its own.
	 *
	 * @var int
	 */
	private static $count = 0;

	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_early' ), 20 );
	}

	public static function register_assets() {
		wp_register_style( self::HANDLE, WPAI_URL . 'assets/css/frontend.css', array(), wpai_asset_version( 'assets/css/frontend.css' ) );
		wp_register_script(
			self::HANDLE,
			WPAI_URL . 'assets/js/frontend.js',
			array(),
			wpai_asset_version( 'assets/js/frontend.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Stylesheet in <head> when the page's content has the shortcode;
	 * otherwise the shortcode enqueues it in the footer (the image stays
	 * hidden until frontend.js shows it, so nothing jumps).
	 */
	public static function enqueue_early() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && has_shortcode( (string) $post->post_content, self::SHORTCODE ) ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Output of [wp_animated_image id="…"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, self::SHORTCODE );
		$id   = absint( $atts['id'] );
		$post = $id ? get_post( $id ) : null;

		if ( ! $post || WPAI_Settings::POST_TYPE !== $post->post_type ) {
			return '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}

		$s   = WPAI_Settings::get( $id );
		$src = $s['image_id'] ? wp_get_attachment_image_url( $s['image_id'], 'full' ) : '';
		if ( ! $src ) {
			return '';
		}

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );

		$uid = 'wpai-' . $id . '-' . ( ++self::$count );

		return '<style id="' . esc_attr( $uid ) . '-css">' . self::css( '#' . $uid, $s ) . '</style>'
			. self::markup( $s, $src, $uid );
	}

	/**
	 * Per screen, what frontend.js needs: wander [ x %, y %, min s, max s ] or 0, and clip.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function screens( $s ) {
		$out = array();
		foreach ( WPAI_Settings::DEVICES as $device ) {
			$r     = WPAI_Settings::resolve( $s, $device );
			$min   = (float) $r['wander_min'];
			$max   = (float) $r['wander_max'];
			$moves = in_array( $r['mode'], array( 'wander', 'both' ), true ) && ( (float) $r['wander_x'] > 0 || (float) $r['wander_y'] > 0 );

			$out[ $device ] = array(
				'w'    => $moves ? array( (float) $r['wander_x'], (float) $r['wander_y'], min( $min, $max ), max( $min, $max ) ) : 0,
				'clip' => '1' === $r['clip'] ? 1 : 0,
			);
		}
		return $out;
	}

	/**
	 * The element itself (also used by the editor preview).
	 *
	 * @param array  $s       Settings.
	 * @param string $src     Image URL.
	 * @param string $uid     Element id ('' = none).
	 * @param bool   $preview Editor preview: not set up by frontend.js (admin.js drives it).
	 * @return string
	 */
	public static function markup( $s, $src, $uid = '', $preview = false ) {
		$attrs = array(
			'class'               => 'wpai',
			'style'               => 'display:none',
			'aria-hidden'         => 'true',
			'data-wpai'           => '',
			'data-wpai-screens'   => wp_json_encode( self::screens( $s ) ),
			'data-wpai-container' => $s['container'],
		);
		if ( $uid ) {
			$attrs = array( 'id' => $uid ) + $attrs;
		}
		if ( $preview ) {
			$attrs = array(
				'id'          => 'wpai-preview-el',
				'class'       => 'wpai wpai--preview',
				'aria-hidden' => 'true',
			);
		}

		$html = '<div';
		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		$html .= '><div class="wpai__pos"><div class="wpai__move"><div class="wpai__spin">'
			. '<img src="' . esc_url( $src ) . '" alt="" decoding="async">'
			. '</div></div></div></div>';

		return $html;
	}

	/**
	 * Per-screen CSS variables: desktop, then only what tablet and mobile change.
	 *
	 * @param string $selector Element selector.
	 * @param array  $s        Settings.
	 * @return string
	 */
	public static function css( $selector, $s ) {
		$css = '';
		foreach ( WPAI_Settings::DEVICES as $device ) {
			$vars = self::device_vars( $s['devices'][ $device ], 'desktop' === $device );
			if ( ! $vars ) {
				continue;
			}
			$rule = $selector . '{' . implode( ';', $vars ) . '}';
			if ( 'desktop' !== $device ) {
				$rule = '@media (max-width:' . WPAI_Settings::BREAKPOINTS[ $device ] . 'px){' . $rule . '}';
			}
			$css .= $rule;
		}
		return $css;
	}

	/**
	 * CSS variables of one screen. Values are sanitized numbers and values
	 * from fixed lists (WPAI_Settings), so they are safe in CSS as they are.
	 *
	 * @param array $d       Screen values.
	 * @param bool  $desktop Desktop.
	 * @return array
	 */
	private static function device_vars( $d, $desktop ) {
		$vars = array();

		if ( '' !== $d['anchor'] && isset( WPAI_Settings::ANCHORS[ $d['anchor'] ] ) ) {
			list( $h, $v ) = WPAI_Settings::ANCHORS[ $d['anchor'] ];
			$vars[]        = '--wpai-h:' . $h;
			$vars[]        = '--wpai-v:' . $v;
		}
		if ( '' !== $d['x'] ) {
			$vars[] = '--wpai-x:' . $d['x'] . $d['x_unit'];
		}
		if ( '' !== $d['y'] ) {
			$vars[] = '--wpai-y:' . $d['y'] . $d['y_unit'];
		}
		if ( '' !== $d['size'] ) {
			$vars[] = '--wpai-w:' . $d['size'] . $d['size_unit'];
		}
		if ( '' !== $d['max_size'] ) {
			$vars[] = '--wpai-maxw:' . ( (float) $d['max_size'] > 0 ? $d['max_size'] . 'px' : 'none' );
		} elseif ( $desktop ) {
			$vars[] = '--wpai-maxw:none';
		}
		if ( '' !== $d['opacity'] ) {
			$vars[] = '--wpai-o:' . round( (float) $d['opacity'] / 100, 3 );
		}
		if ( '' !== $d['display'] ) {
			$vars[] = '--wpai-d:' . ( 'hide' === $d['display'] ? 'none' : 'block' );
		}
		if ( '' !== $d['mode'] ) {
			$vars[] = '--wpai-anim:' . ( in_array( $d['mode'], array( 'spin', 'both' ), true ) ? 'wpai-spin' : 'none' );
		}
		if ( '' !== $d['spin_duration'] ) {
			$vars[] = '--wpai-spin:' . $d['spin_duration'] . 's';
		}
		if ( '' !== $d['spin_direction'] ) {
			$vars[] = '--wpai-dir:' . ( 'ccw' === $d['spin_direction'] ? 'reverse' : 'normal' );
		}
		if ( '' !== $d['layer'] ) {
			$vars[] = '--wpai-z:' . ( 'above' === $d['layer'] ? '5' : '-1' );
		}

		return $vars;
	}
}
