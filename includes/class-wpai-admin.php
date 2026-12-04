<?php
/**
 * Editor of an animation: meta boxes, saving, list columns.
 *
 * Main column: the preview (its own Desktop / Tablet / Mobile switch) and
 * four cards (Position, Size, Motion, Display). Responsive as in WP Swiper:
 * every field has small device icons at the end of its label line, holds a
 * value per screen and shows the one of the screen chosen; one screen for
 * the whole editor (any icon switches every field and the preview); a dot on
 * the tablet / mobile icon = a value of its own there; an empty value shows
 * what it inherits, a choice has "Inherit".
 * Side: Image, Insert, Advanced (container — the same on every screen).
 *
 * @package WP_Animated_Image
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPAI_Admin {

	const NONCE = 'wpai_save';

	public static function init() {
		$type = WPAI_Settings::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/**
	 * Screens: label, icon, breakpoint note.
	 *
	 * @return array
	 */
	private static function screens() {
		return array(
			'desktop' => array( __( 'Desktop', 'wp-animated-image' ), 'dashicons-desktop', '' ),
			'tablet'  => array( __( 'Tablet', 'wp-animated-image' ), 'dashicons-tablet', '≤ 1024' ),
			'mobile'  => array( __( 'Mobile', 'wp-animated-image' ), 'dashicons-smartphone', '≤ 767' ),
		);
	}

	/* ---------- Assets ---------- */

	public static function assets() {
		$screen = get_current_screen();
		if ( ! $screen || WPAI_Settings::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'wpai-admin', WPAI_URL . 'assets/css/admin.css', array(), wpai_asset_version( 'assets/css/admin.css' ) );
		if ( 'post' !== $screen->base ) {
			return; // The list only needs the column styles.
		}

		wp_enqueue_media();
		wp_enqueue_style( WPAI_Render::HANDLE );
		wp_enqueue_script( WPAI_Render::HANDLE );
		wp_enqueue_script( 'wpai-admin', WPAI_URL . 'assets/js/admin.js', array( 'jquery', WPAI_Render::HANDLE ), wpai_asset_version( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'wpai-admin',
			'wpaiAdmin',
			array(
				'anchors' => WPAI_Settings::ANCHORS,
				'i18n'    => array(
					'choose' => __( 'Choose an image', 'wp-animated-image' ),
					'use'    => __( 'Use this image', 'wp-animated-image' ),
					'none'   => __( 'no limit', 'wp-animated-image' ),
					'copied' => __( 'Copied', 'wp-animated-image' ),
				),
			)
		);
	}

	/* ---------- Meta boxes ---------- */

	public static function boxes() {
		$type = WPAI_Settings::POST_TYPE;
		add_meta_box( 'wpai_settings', __( 'Animation', 'wp-animated-image' ), array( __CLASS__, 'settings_box' ), $type, 'normal', 'high' );
		add_meta_box( 'wpai_image', __( 'Image', 'wp-animated-image' ), array( __CLASS__, 'image_box' ), $type, 'side', 'high' );
		add_meta_box( 'wpai_usage', __( 'Insert', 'wp-animated-image' ), array( __CLASS__, 'usage_box' ), $type, 'side', 'default' );
		add_meta_box( 'wpai_advanced', __( 'Advanced', 'wp-animated-image' ), array( __CLASS__, 'advanced_box' ), $type, 'side', 'low' );
	}

	/**
	 * @param WP_Post $post Animation.
	 */
	public static function image_box( $post ) {
		$s   = WPAI_Settings::get( $post->ID );
		$url = $s['image_id'] ? wp_get_attachment_image_url( $s['image_id'], 'medium' ) : '';
		?>
		<div class="wpai-image<?php echo $url ? ' has-image' : ''; ?>">
			<input type="hidden" name="wpai[image_id]" id="wpai-image-id" value="<?php echo esc_attr( $s['image_id'] ); ?>">
			<button type="button" class="wpai-image__thumb" id="wpai-image-pick" aria-label="<?php esc_attr_e( 'Choose image', 'wp-animated-image' ); ?>">
				<img id="wpai-image-thumb" src="<?php echo esc_url( $url ); ?>" alt="">
				<span class="wpai-image__empty"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?php esc_html_e( 'Choose image', 'wp-animated-image' ); ?></span>
			</button>
			<div class="wpai-image__actions">
				<button type="button" class="button" id="wpai-image-select"><?php esc_html_e( 'Replace', 'wp-animated-image' ); ?></button>
				<button type="button" class="button-link button-link-delete" id="wpai-image-remove"><?php esc_html_e( 'Remove', 'wp-animated-image' ); ?></button>
			</div>
			<p class="description"><?php esc_html_e( 'SVG, PNG or WebP with a transparent background.', 'wp-animated-image' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Preview with its screen switch, then the cards.
	 *
	 * @param WP_Post $post Animation.
	 */
	public static function settings_box( $post ) {
		$s    = WPAI_Settings::get( $post->ID );
		$full = $s['image_id'] ? wp_get_attachment_image_url( $s['image_id'], 'full' ) : '';
		$sec  = __( 's', 'wp-animated-image' );

		wp_nonce_field( self::NONCE, 'wpai_nonce' );
		?>
		<div class="wpai-editor" id="wpai-editor">
			<div class="wpai-toolbar">
				<div class="wpai-switch" role="group" aria-label="<?php esc_attr_e( 'Preview screen', 'wp-animated-image' ); ?>">
					<?php foreach ( self::screens() as $device => $info ) : ?>
						<button type="button" class="wpai-switch__btn" data-device="<?php echo esc_attr( $device ); ?>" aria-pressed="false">
							<span class="dashicons <?php echo esc_attr( $info[1] ); ?>" aria-hidden="true"></span>
							<span><?php echo esc_html( $info[0] ); ?></span>
							<?php if ( $info[2] ) : ?>
								<small><?php echo esc_html( $info[2] ); ?></small>
							<?php endif; ?>
						</button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="button button-small" id="wpai-bg-toggle" title="<?php esc_attr_e( 'Light / dark background', 'wp-animated-image' ); ?>">
					<span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
				</button>
			</div>

			<div class="wpai-preview is-dark" id="wpai-preview">
				<div class="wpai-preview__frame">
					<div class="wpai-preview__stage">
						<div class="wpai-preview__content" aria-hidden="true">
							<span class="l1"></span><span class="l2"></span><span class="l3"></span><span class="btn"></span>
						</div>
						<?php echo WPAI_Render::markup( $s, (string) $full, '', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup(). ?>
					</div>
				</div>
				<p class="wpai-preview__note wpai-preview__empty"><?php esc_html_e( 'Choose an image to see the preview.', 'wp-animated-image' ); ?></p>
				<p class="wpai-preview__note wpai-preview__hidden"><?php esc_html_e( 'Hidden on this screen.', 'wp-animated-image' ); ?></p>
			</div>

			<div class="wpai-cards">

				<section class="wpai-card">
					<h4 class="wpai-card__title"><?php esc_html_e( 'Position', 'wp-animated-image' ); ?></h4>
					<div class="wpai-card__split">
						<?php
						self::field(
							$s,
							'anchor',
							__( 'Anchor', 'wp-animated-image' ),
							'',
							function ( $p, $v, $desktop ) {
								self::anchor( $p, $v['anchor'], $desktop );
							}
						);
						?>
						<div class="wpai-card__stack">
							<?php
							self::field(
								$s,
								'x',
								__( 'Offset X', 'wp-animated-image' ),
								__( '+ right, − left', 'wp-animated-image' ),
								function ( $p, $v ) {
									self::num_unit( $p, 'x', $v['x'], WPAI_Settings::X_UNITS, $v['x_unit'] );
								}
							);
							self::field(
								$s,
								'y',
								__( 'Offset Y', 'wp-animated-image' ),
								__( '+ down, − up', 'wp-animated-image' ),
								function ( $p, $v ) {
									self::num_unit( $p, 'y', $v['y'], WPAI_Settings::Y_UNITS, $v['y_unit'] );
								}
							);
							?>
						</div>
					</div>
				</section>

				<section class="wpai-card">
					<h4 class="wpai-card__title"><?php esc_html_e( 'Size', 'wp-animated-image' ); ?></h4>
					<?php
					self::field(
						$s,
						'size',
						__( 'Width', 'wp-animated-image' ),
						'',
						function ( $p, $v ) {
							self::num_unit( $p, 'size', $v['size'], WPAI_Settings::SIZE_UNITS, $v['size_unit'], array( 'min' => 0 ) );
						}
					);
					self::field(
						$s,
						'max_size',
						__( 'Max width', 'wp-animated-image' ),
						__( 'Empty or 0 = no limit', 'wp-animated-image' ),
						function ( $p, $v ) {
							self::num_unit( $p, 'max_size', $v['max_size'], array( 'px' ), 'px', array( 'min' => 0 ) );
						}
					);
					self::field(
						$s,
						'opacity',
						__( 'Opacity', 'wp-animated-image' ),
						'',
						function ( $p, $v ) {
							echo '<div class="wpai-range">';
							echo '<input type="range" min="0" max="100" step="1" value="' . esc_attr( '' === $v['opacity'] ? 100 : $v['opacity'] ) . '" aria-hidden="true" tabindex="-1">';
							self::num_unit( $p, 'opacity', $v['opacity'], array( '%' ), '%', array( 'min' => 0, 'max' => 100, 'step' => 1 ) );
							echo '</div>';
						}
					);
					?>
				</section>

				<section class="wpai-card">
					<h4 class="wpai-card__title"><?php esc_html_e( 'Motion', 'wp-animated-image' ); ?></h4>
					<?php
					self::field(
						$s,
						'mode',
						__( 'Type', 'wp-animated-image' ),
						'',
						function ( $p, $v, $desktop ) {
							self::segments(
								$p,
								'mode',
								$v['mode'],
								array(
									'spin'   => __( 'Spin', 'wp-animated-image' ),
									'wander' => __( 'Wander', 'wp-animated-image' ),
									'both'   => __( 'Both', 'wp-animated-image' ),
									'static' => __( 'Static', 'wp-animated-image' ),
								),
								$desktop
							);
						}
					);
					?>
					<div class="wpai-row" data-modes="spin both">
						<?php
						self::field(
							$s,
							'spin_duration',
							__( 'One turn', 'wp-animated-image' ),
							'',
							function ( $p, $v ) use ( $sec ) {
								self::num_unit( $p, 'spin_duration', $v['spin_duration'], array( $sec ), $sec, array( 'min' => 1, 'max' => 3600 ) );
							}
						);
						self::field(
							$s,
							'spin_direction',
							__( 'Direction', 'wp-animated-image' ),
							'',
							function ( $p, $v, $desktop ) {
								self::segments(
									$p,
									'spin_direction',
									$v['spin_direction'],
									array(
										'cw'  => array( '↻', __( 'Clockwise', 'wp-animated-image' ) ),
										'ccw' => array( '↺', __( 'Counter-clockwise', 'wp-animated-image' ) ),
									),
									$desktop
								);
							}
						);
						?>
					</div>
					<div class="wpai-row" data-modes="wander both">
						<?php
						self::field(
							$s,
							'wander_x',
							__( 'Drift X', 'wp-animated-image' ),
							'',
							function ( $p, $v ) {
								self::num_unit( $p, 'wander_x', $v['wander_x'], array( '%' ), '%', array( 'min' => 0, 'max' => 100 ) );
							}
						);
						self::field(
							$s,
							'wander_y',
							__( 'Drift Y', 'wp-animated-image' ),
							'',
							function ( $p, $v ) {
								self::num_unit( $p, 'wander_y', $v['wander_y'], array( '%' ), '%', array( 'min' => 0, 'max' => 100 ) );
							}
						);
						?>
					</div>
					<div class="wpai-row" data-modes="wander both">
						<?php
						self::field(
							$s,
							'wander_min',
							__( 'One move, from', 'wp-animated-image' ),
							'',
							function ( $p, $v ) use ( $sec ) {
								self::num_unit( $p, 'wander_min', $v['wander_min'], array( $sec ), $sec, array( 'min' => 1, 'max' => 600 ) );
							}
						);
						self::field(
							$s,
							'wander_max',
							__( 'to', 'wp-animated-image' ),
							'',
							function ( $p, $v ) use ( $sec ) {
								self::num_unit( $p, 'wander_max', $v['wander_max'], array( $sec ), $sec, array( 'min' => 1, 'max' => 600 ) );
							}
						);
						?>
					</div>
				</section>

				<section class="wpai-card">
					<h4 class="wpai-card__title"><?php esc_html_e( 'Display', 'wp-animated-image' ); ?></h4>
					<?php
					self::field(
						$s,
						'display',
						__( 'Show on this screen', 'wp-animated-image' ),
						'',
						function ( $p, $v, $desktop ) {
							self::segments(
								$p,
								'display',
								$v['display'],
								array(
									'show' => __( 'Show', 'wp-animated-image' ),
									'hide' => __( 'Hide', 'wp-animated-image' ),
								),
								$desktop
							);
						}
					);
					self::field(
						$s,
						'layer',
						__( 'Layer', 'wp-animated-image' ),
						'',
						function ( $p, $v, $desktop ) {
							self::segments(
								$p,
								'layer',
								$v['layer'],
								array(
									'behind' => __( 'Behind content', 'wp-animated-image' ),
									'above'  => __( 'Above content', 'wp-animated-image' ),
								),
								$desktop
							);
						}
					);
					self::field(
						$s,
						'clip',
						__( 'Section edges', 'wp-animated-image' ),
						'',
						function ( $p, $v, $desktop ) {
							self::segments(
								$p,
								'clip',
								$v['clip'],
								array(
									'1' => __( 'Cut off', 'wp-animated-image' ),
									'0' => __( 'Let it out', 'wp-animated-image' ),
								),
								$desktop
							);
						}
					);
					?>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * @param WP_Post $post Animation.
	 */
	public static function usage_box( $post ) {
		$code = '[' . WPAI_Render::SHORTCODE . ' id="' . (int) $post->ID . '"]';
		?>
		<div class="wpai-code">
			<input type="text" readonly class="code" id="wpai-shortcode" value="<?php echo esc_attr( $code ); ?>" onfocus="this.select()">
			<button type="button" class="button" id="wpai-copy" title="<?php esc_attr_e( 'Copy', 'wp-animated-image' ); ?>"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button>
		</div>
		<p class="description">
			<?php esc_html_e( 'Put it inside the row (section) the image should move in, or use the "Animated image" element in WPBakery. Shown once published.', 'wp-animated-image' ); ?>
		</p>
		<?php
	}

	/**
	 * @param WP_Post $post Animation.
	 */
	public static function advanced_box( $post ) {
		$s = WPAI_Settings::get( $post->ID );
		?>
		<label for="wpai-container" class="wpai-side-label"><?php esc_html_e( 'Container (CSS selector)', 'wp-animated-image' ); ?></label>
		<input type="text" class="widefat code" id="wpai-container" name="wpai[container]" value="<?php echo esc_attr( $s['container'] ); ?>" placeholder=".vc_row">
		<p class="description"><?php esc_html_e( 'The block the image moves in. Empty = the nearest row / section around the shortcode. Same on all screens.', 'wp-animated-image' ); ?></p>
		<?php
	}

	/* ---------- Control helpers ---------- */

	/**
	 * One responsive field: label, hint and the device icons on one line,
	 * then a value per screen (only the chosen screen's in view, admin.js).
	 *
	 * @param array    $s      Settings.
	 * @param string   $key    Field key.
	 * @param string   $label  Label.
	 * @param string   $hint   Small hint after the label.
	 * @param callable $render function( $name_prefix, $screen_values, $is_desktop ) prints one screen's control.
	 */
	private static function field( $s, $key, $label, $hint, $render ) {
		echo '<div class="wpai-ctl" data-key="' . esc_attr( $key ) . '">';
		echo '<div class="wpai-ctl__head">';
		echo '<span class="wpai-ctl__label">' . esc_html( $label ) . '</span>';
		if ( $hint ) {
			echo '<span class="wpai-ctl__hint">' . esc_html( $hint ) . '</span>';
		}
		echo '<span class="wpai-devs" role="group" aria-label="' . esc_attr__( 'Screen', 'wp-animated-image' ) . '">';
		foreach ( self::screens() as $device => $info ) {
			echo '<button type="button" class="wpai-devs__btn" data-device="' . esc_attr( $device ) . '" aria-pressed="false" title="' . esc_attr( $info[0] ) . '">'
				. '<span class="dashicons ' . esc_attr( $info[1] ) . '" aria-hidden="true"></span></button>';
		}
		echo '</span></div>';

		foreach ( WPAI_Settings::DEVICES as $device ) {
			echo '<div class="wpai-dev" data-device="' . esc_attr( $device ) . '"' . ( 'desktop' === $device ? '' : ' hidden' ) . '>';
			call_user_func( $render, 'wpai[devices][' . $device . ']', $s['devices'][ $device ], 'desktop' === $device );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Number with its unit in one field. One unit = plain text, several = a select.
	 *
	 * @param string $p     Name prefix.
	 * @param string $key   Field key.
	 * @param string $value Value.
	 * @param array  $units Units.
	 * @param string $unit  Current unit.
	 * @param array  $attrs min / max / step.
	 */
	private static function num_unit( $p, $key, $value, $units, $unit, $attrs = array() ) {
		$attrs += array( 'step' => 'any' );
		echo '<span class="wpai-input">';
		echo '<input type="number" name="' . esc_attr( $p . '[' . $key . ']' ) . '" value="' . esc_attr( $value ) . '"';
		foreach ( $attrs as $attr => $attr_value ) {
			echo ' ' . esc_attr( $attr ) . '="' . esc_attr( $attr_value ) . '"';
		}
		echo '>';
		if ( count( $units ) > 1 ) {
			echo '<select name="' . esc_attr( $p . '[' . $key . '_unit]' ) . '">';
			foreach ( $units as $u ) {
				echo '<option value="' . esc_attr( $u ) . '"' . selected( $unit, $u, false ) . '>' . esc_html( $u ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<span class="wpai-input__unit">' . esc_html( $units[0] ) . '</span>';
		}
		echo '</span>';
	}

	/**
	 * Segmented buttons (radios). Tablet / mobile start with "Inherit" (value '').
	 *
	 * @param string $p       Name prefix.
	 * @param string $key     Field key.
	 * @param string $value   Value.
	 * @param array  $options value => label, or value => [ icon, label ].
	 * @param bool   $desktop Desktop (no Inherit).
	 */
	private static function segments( $p, $key, $value, $options, $desktop ) {
		if ( ! $desktop ) {
			$options = array( '' => __( 'Inherit', 'wp-animated-image' ) ) + $options;
		}
		echo '<div class="wpai-seg" role="radiogroup">';
		foreach ( $options as $option => $label ) {
			$icon  = is_array( $label ) ? $label[0] : '';
			$title = is_array( $label ) ? $label[1] : $label;
			$class = '' === (string) $option ? ' class="wpai-seg__inherit"' : '';
			echo '<label' . $class . ( $icon ? ' title="' . esc_attr( $title ) . '"' : '' ) . '>';
			echo '<input type="radio" name="' . esc_attr( $p . '[' . $key . ']' ) . '" value="' . esc_attr( $option ) . '"' . checked( (string) $value, (string) $option, false ) . '>';
			echo '<span>' . ( $icon ? '<b aria-hidden="true">' . esc_html( $icon ) . '</b><span class="screen-reader-text">' . esc_html( $title ) . '</span>' : esc_html( $title ) ) . '</span>';
			echo '</label>';
		}
		echo '</div>';
	}

	/**
	 * Anchor: 3 × 3 points; tablet / mobile with "Inherit" under them.
	 *
	 * @param string $p       Name prefix.
	 * @param string $value   Value.
	 * @param bool   $desktop Desktop (no Inherit).
	 */
	private static function anchor( $p, $value, $desktop ) {
		echo '<div class="wpai-anchor" role="radiogroup">';
		foreach ( WPAI_Settings::anchor_labels() as $anchor => $label ) {
			echo '<label title="' . esc_attr( $label ) . '">';
			echo '<input type="radio" name="' . esc_attr( $p . '[anchor]' ) . '" value="' . esc_attr( $anchor ) . '"' . checked( $value, $anchor, false ) . '>';
			echo '<span></span><span class="screen-reader-text">' . esc_html( $label ) . '</span>';
			echo '</label>';
		}
		echo '</div>';
		if ( ! $desktop ) {
			echo '<div class="wpai-seg wpai-seg--small"><label class="wpai-seg__inherit">';
			echo '<input type="radio" name="' . esc_attr( $p . '[anchor]' ) . '" value=""' . checked( $value, '', false ) . '>';
			echo '<span>' . esc_html__( 'Inherit', 'wp-animated-image' ) . '</span></label></div>';
		}
	}

	/* ---------- Saving ---------- */

	/**
	 * @param int     $post_id Animation ID.
	 * @param WP_Post $post    Animation.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wpai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpai_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Every value is checked in WPAI_Settings::sanitize().
		$raw = isset( $_POST['wpai'] ) && is_array( $_POST['wpai'] ) ? wp_unslash( $_POST['wpai'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_post_meta( $post_id, WPAI_Settings::META, WPAI_Settings::sanitize( $raw ) );
	}

	/* ---------- List columns ---------- */

	/**
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$out['wpai_image'] = __( 'Image', 'wp-animated-image' );
			}
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['wpai_shortcode'] = __( 'Shortcode', 'wp-animated-image' );
			}
		}
		return $out;
	}

	/**
	 * @param string $column  Column.
	 * @param int    $post_id Animation ID.
	 */
	public static function column( $column, $post_id ) {
		if ( 'wpai_image' === $column ) {
			$s   = WPAI_Settings::get( $post_id );
			$url = $s['image_id'] ? wp_get_attachment_image_url( $s['image_id'], 'thumbnail' ) : '';
			if ( $url ) {
				echo '<img class="wpai-col-thumb" src="' . esc_url( $url ) . '" alt="">';
			}
		} elseif ( 'wpai_shortcode' === $column ) {
			echo '<code>[' . esc_html( WPAI_Render::SHORTCODE ) . ' id="' . (int) $post_id . '"]</code>';
		}
	}
}
