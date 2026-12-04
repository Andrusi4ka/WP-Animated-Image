<?php
/**
 * Settings of one animation: the schema, defaults, sanitizing and reading.
 *
 * Stored as one array in the post meta WPAI_Settings::META:
 *   image_id, container        — the same on every screen;
 *   devices => desktop | tablet | mobile => every key of FIELDS.
 * Desktop has every value (max_size may be empty = no limit); tablet and
 * mobile may leave a value '' = take it from the larger screen.
 *
 * @package WP_Animated_Image
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPAI_Settings {

	const POST_TYPE = 'wpai_animation';
	const META      = '_wpai_settings';

	const DEVICES = array( 'desktop', 'tablet', 'mobile' );

	// Breakpoints: tablet up to 1024 px, mobile up to 767 px (as in WP Swiper).
	const BREAKPOINTS = array(
		'tablet' => 1024,
		'mobile' => 767,
	);

	const MODES = array( 'spin', 'wander', 'both', 'static' );

	// Anchor => [ horizontal %, vertical % ] of the container and of the image.
	const ANCHORS = array(
		'top-left'      => array( 0, 0 ),
		'top-center'    => array( 50, 0 ),
		'top-right'     => array( 100, 0 ),
		'center-left'   => array( 0, 50 ),
		'center'        => array( 50, 50 ),
		'center-right'  => array( 100, 50 ),
		'bottom-left'   => array( 0, 100 ),
		'bottom-center' => array( 50, 100 ),
		'bottom-right'  => array( 100, 100 ),
	);

	const X_UNITS    = array( 'px', '%', 'vw' );
	const Y_UNITS    = array( 'px', '%', 'vh', 'vw' );
	const SIZE_UNITS = array( 'px', '%', 'vw' );

	// Per-screen fields: [ type, options or min, max ]. Units go with their number.
	const FIELDS = array(
		'anchor'         => array( 'choice', 'anchors' ),
		'x'              => array( 'num', -10000, 10000 ),
		'x_unit'         => array( 'unit', self::X_UNITS ),
		'y'              => array( 'num', -10000, 10000 ),
		'y_unit'         => array( 'unit', self::Y_UNITS ),
		'size'           => array( 'num', 0, 10000 ),
		'size_unit'      => array( 'unit', self::SIZE_UNITS ),
		'max_size'       => array( 'num', 0, 10000 ),
		'opacity'        => array( 'num', 0, 100 ),
		'display'        => array( 'choice', array( 'show', 'hide' ) ),
		'mode'           => array( 'choice', self::MODES ),
		'spin_duration'  => array( 'num', 1, 3600 ),
		'spin_direction' => array( 'choice', array( 'cw', 'ccw' ) ),
		'wander_x'       => array( 'num', 0, 100 ),
		'wander_y'       => array( 'num', 0, 100 ),
		'wander_min'     => array( 'num', 1, 600 ),
		'wander_max'     => array( 'num', 1, 600 ),
		'layer'          => array( 'choice', array( 'behind', 'above' ) ),
		'clip'           => array( 'choice', array( '1', '0' ) ),
	);

	// Keys that were general (not per screen) in 1.0.
	const LEGACY_GENERAL = array( 'mode', 'spin_duration', 'spin_direction', 'wander_x', 'wander_y', 'wander_min', 'wander_max', 'layer', 'clip' );

	/**
	 * Anchor names for the editor.
	 *
	 * @return array
	 */
	public static function anchor_labels() {
		return array(
			'top-left'      => __( 'Top left', 'wp-animated-image' ),
			'top-center'    => __( 'Top center', 'wp-animated-image' ),
			'top-right'     => __( 'Top right', 'wp-animated-image' ),
			'center-left'   => __( 'Center left', 'wp-animated-image' ),
			'center'        => __( 'Center', 'wp-animated-image' ),
			'center-right'  => __( 'Center right', 'wp-animated-image' ),
			'bottom-left'   => __( 'Bottom left', 'wp-animated-image' ),
			'bottom-center' => __( 'Bottom center', 'wp-animated-image' ),
			'bottom-right'  => __( 'Bottom right', 'wp-animated-image' ),
		);
	}

	/**
	 * Defaults: the hero chevrons of the Stord Mobilkran mockup
	 * (right -6vw, vertically centered, min(58vw, 760px), 10 %, one turn a minute).
	 *
	 * @return array
	 */
	public static function defaults() {
		$inherit = array_fill_keys( array_keys( self::FIELDS ), '' );
		// A unit is used only together with its number, so it always has one.
		$inherit['x_unit']    = 'vw';
		$inherit['y_unit']    = 'px';
		$inherit['size_unit'] = 'vw';

		return array(
			'image_id'  => 0,
			'container' => '',
			'devices'   => array(
				'desktop' => array(
					'anchor'         => 'center-right',
					'x'              => '6',
					'x_unit'         => 'vw',
					'y'              => '0',
					'y_unit'         => 'px',
					'size'           => '58',
					'size_unit'      => 'vw',
					'max_size'       => '760',
					'opacity'        => '10',
					'display'        => 'show',
					'mode'           => 'spin',
					'spin_duration'  => '60',
					'spin_direction' => 'cw',
					'wander_x'       => '15',
					'wander_y'       => '15',
					'wander_min'     => '25',
					'wander_max'     => '45',
					'layer'          => 'behind',
					'clip'           => '1',
				),
				'tablet'  => $inherit,
				'mobile'  => $inherit,
			),
		);
	}

	/**
	 * Settings of an animation, defaults filled in.
	 *
	 * @param int $post_id Animation ID.
	 * @return array
	 */
	public static function get( $post_id ) {
		$raw = get_post_meta( $post_id, self::META, true );
		if ( ! is_array( $raw ) ) {
			return self::defaults();
		}
		return self::sanitize( self::migrate( $raw ) );
	}

	/**
	 * 1.0 kept motion, layer and clip for all screens: they become desktop's
	 * (tablet and mobile inherit them, so nothing changes on the site).
	 *
	 * @param array $raw Stored settings.
	 * @return array
	 */
	public static function migrate( $raw ) {
		if ( ! isset( $raw['devices']['desktop'] ) || ! is_array( $raw['devices']['desktop'] ) ) {
			return $raw;
		}
		foreach ( self::LEGACY_GENERAL as $key ) {
			if ( array_key_exists( $key, $raw ) && ! array_key_exists( $key, $raw['devices']['desktop'] ) ) {
				$raw['devices']['desktop'][ $key ] = 'clip' === $key ? ( empty( $raw[ $key ] ) ? '0' : '1' ) : $raw[ $key ];
			}
			unset( $raw[ $key ] );
		}
		return $raw;
	}

	/**
	 * Clean settings from the editor form (or from the database).
	 *
	 * @param array $in Raw values.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		$image           = isset( $in['image_id'] ) ? absint( $in['image_id'] ) : 0;
		$out['image_id'] = ( $image && 'attachment' === get_post_type( $image ) ) ? $image : 0;
		$out['container'] = self::selector( isset( $in['container'] ) ? $in['container'] : '' );

		$devices        = isset( $in['devices'] ) && is_array( $in['devices'] ) ? $in['devices'] : array();
		$out['devices'] = array();
		foreach ( self::DEVICES as $device ) {
			$out['devices'][ $device ] = self::device(
				isset( $devices[ $device ] ) && is_array( $devices[ $device ] ) ? $devices[ $device ] : array(),
				'desktop' === $device,
				$d['devices'][ $device ]
			);
		}

		return $out;
	}

	/**
	 * One screen's values.
	 *
	 * @param array $in      Raw values.
	 * @param bool  $desktop Desktop (no inheriting).
	 * @param array $d       Defaults of this screen.
	 * @return array
	 */
	private static function device( $in, $desktop, $d ) {
		$out = array();
		foreach ( self::FIELDS as $key => $spec ) {
			$raw = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? trim( (string) $in[ $key ] ) : '';
			// Empty: inherit on tablet / mobile; on desktop only "no max width".
			$allow_empty = ! $desktop || 'max_size' === $key;

			switch ( $spec[0] ) {
				case 'unit':
					$out[ $key ] = in_array( $raw, $spec[1], true ) ? $raw : $d[ $key ];
					break;

				case 'choice':
					$allowed = 'anchors' === $spec[1] ? array_keys( self::ANCHORS ) : $spec[1];
					if ( '' === $raw && $allow_empty ) {
						$out[ $key ] = '';
					} else {
						$out[ $key ] = in_array( $raw, $allowed, true ) ? $raw : ( $desktop ? $d[ $key ] : '' );
					}
					break;

				default:
					$raw = str_replace( ',', '.', $raw );
					if ( '' === $raw || ! is_numeric( $raw ) ) {
						$out[ $key ] = $allow_empty ? '' : $d[ $key ];
					} else {
						$out[ $key ] = (string) round( min( $spec[2], max( $spec[1], (float) $raw ) ), 2 );
					}
			}
		}
		return $out;
	}

	/**
	 * Every value of one screen, the empty ones taken from the larger screens.
	 *
	 * @param array  $s      Settings.
	 * @param string $device Screen.
	 * @return array
	 */
	public static function resolve( $s, $device ) {
		$chain = array( 'desktop' );
		if ( 'tablet' === $device || 'mobile' === $device ) {
			$chain[] = 'tablet';
		}
		if ( 'mobile' === $device ) {
			$chain[] = 'mobile';
		}

		$out = array();
		foreach ( $chain as $screen ) {
			foreach ( self::FIELDS as $key => $spec ) {
				if ( 'unit' === $spec[0] ) {
					continue; // Taken with its number below.
				}
				$value = $s['devices'][ $screen ][ $key ];
				if ( '' === $value && isset( $out[ $key ] ) ) {
					continue;
				}
				$out[ $key ] = $value;
				if ( isset( self::FIELDS[ $key . '_unit' ] ) ) {
					$out[ $key . '_unit' ] = $s['devices'][ $screen ][ $key . '_unit' ];
				}
			}
		}
		return $out;
	}

	/**
	 * A CSS selector for the container: no characters that could end the
	 * attribute or start CSS of its own.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function selector( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = sanitize_text_field( (string) $value );
		$value = str_replace( array( '{', '}', '<', '>', ';', '"', '\\' ), '', $value );
		return substr( trim( $value ), 0, 200 );
	}
}
