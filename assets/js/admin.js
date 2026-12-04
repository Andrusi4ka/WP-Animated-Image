/* WP Animated Image — animation editor.
 * Responsive as in WP Swiper: each field (.wpai-ctl) keeps a value per
 * screen (.wpai-dev[data-device]) and shows the chosen screen's one. One
 * screen for the whole editor: a field's small device icons or the preview's
 * switch change every field and the preview (kept in localStorage). A dot on
 * the tablet / mobile icon = a value of its own there; empty = inherits from
 * the larger screen (placeholder, grey unit, dashed choice). */
(function ($) {
	'use strict';

	var cfg = window.wpaiAdmin || {};
	var i18n = cfg.i18n || {};
	var ANCHORS = cfg.anchors || {};

	// Simulated screens of the preview (CSS px); the frame scales them to fit.
	var SCREENS = {
		desktop: { w: 1440, h: 760 },
		tablet: { w: 820, h: 760 },
		mobile: { w: 390, h: 760 }
	};
	var MAX_FRAME_H = 380;
	var PARENT = { tablet: 'desktop', mobile: 'tablet' };
	var DEVICE_KEY = 'wpaiDevice';

	var $editor = $('#wpai-editor');
	if (!$editor.length) { return; }

	var $preview = $('#wpai-preview');
	var $frame = $preview.find('.wpai-preview__frame');
	var $stage = $preview.find('.wpai-preview__stage');
	var el = document.getElementById('wpai-preview-el');
	var device = 'desktop';
	var drift = null;
	var driftKey = '';

	try { device = window.localStorage.getItem(DEVICE_KEY) || 'desktop'; } catch (e) { /* private mode */ }
	if (!SCREENS[device]) { device = 'desktop'; }

	/* ---------- Values ---------- */

	function $dev(key, dev) {
		return $editor.find('.wpai-ctl[data-key="' + key + '"] > .wpai-dev[data-device="' + dev + '"]');
	}

	/** This screen's own value ('' = inherit). */
	function own(dev, key) {
		var $d = $dev(key, dev);
		var $radio = $d.find('input[type="radio"]');
		if ($radio.length) { return $radio.filter(':checked').val() || ''; }
		return $.trim(String($d.find('input[type="number"]').val() || ''));
	}

	function unitOf(dev, key) {
		var $sel = $dev(key, dev).find('select');
		return $sel.length ? $sel.val() : '';
	}

	/** First value from this screen up to desktop: { v, u } or null. */
	function resolve(dev, key) {
		for (var d = dev; d; d = PARENT[d]) {
			var v = own(d, key);
			if (v !== '') { return { v: v, u: unitOf(d, key) }; }
		}
		return null;
	}
	function value(dev, key, fallback) {
		var r = resolve(dev, key);
		return r ? r.v : fallback;
	}

	/** A length for the preview stage: vw / vh come from the simulated screen. */
	function length(r, screen, fallback) {
		if (!r) { return fallback; }
		var n = parseFloat(r.v) || 0;
		switch (r.u) {
			case 'vw': return (n * screen.w / 100) + 'px';
			case 'vh': return (n * screen.h / 100) + 'px';
			case '%': return n + '%';
			default: return n + 'px';
		}
	}

	/* ---------- Inherited values and dots ---------- */

	function syncField($c) {
		var key = $c.attr('data-key');

		['tablet', 'mobile'].forEach(function (dev) {
			var $d = $c.children('.wpai-dev[data-device="' + dev + '"]');
			var mine = own(dev, key);
			var inh = resolve(PARENT[dev], key);
			var inherits = mine === '';

			// Dot on the icon: a value of its own on this screen.
			$c.find('.wpai-devs__btn[data-device="' + dev + '"]').toggleClass('has-value', !inherits);

			$d.find('input[type="number"]').attr('placeholder', inh ? inh.v : (key === 'max_size' ? i18n.none : ''));

			var $unit = $d.find('select');
			if (inherits && inh && inh.u) { $unit.val(inh.u); }
			$unit.toggleClass('is-inherited', inherits);

			$d.find('label').removeClass('is-inherited');
			if (inherits && inh) {
				$d.find('input[type="radio"][value="' + inh.v + '"]').closest('label').addClass('is-inherited');
			}

			var $range = $d.find('input[type="range"]');
			if ($range.length) {
				$range.val(inherits ? (inh ? inh.v : 100) : mine).toggleClass('is-inherited', inherits);
			}
		});

		var $dr = $c.children('.wpai-dev[data-device="desktop"]').find('input[type="range"]');
		if ($dr.length) { $dr.val(own('desktop', key) || 100); }
	}

	function syncAll() {
		$editor.find('.wpai-ctl').each(function () { syncField($(this)); });

		// Spin / wander rows: for the motion the chosen screen ends up with.
		var mode = value(device, 'mode', 'spin');
		$editor.find('[data-modes]').each(function () {
			this.hidden = (' ' + this.getAttribute('data-modes') + ' ').indexOf(' ' + mode + ' ') === -1;
		});
	}

	/* ---------- One screen for the whole editor ---------- */

	function setDevice(dev, $focusField) {
		if (!SCREENS[dev]) { return; }
		device = dev;
		try { window.localStorage.setItem(DEVICE_KEY, dev); } catch (e) { /* private mode */ }

		$editor.find('.wpai-switch__btn, .wpai-devs__btn').each(function () {
			var on = this.getAttribute('data-device') === dev;
			$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
		});
		$editor.find('.wpai-dev').each(function () {
			this.hidden = this.getAttribute('data-device') !== dev;
		});
		update();

		if ($focusField) {
			$focusField.children('.wpai-dev[data-device="' + dev + '"]').find('input:not([type="range"]), select').first().trigger('focus');
		}
	}

	/* ---------- Preview ---------- */

	function update() {
		syncAll();
		if (!el) { return; }

		var screen = SCREENS[device];
		var scale = Math.min(($preview.width() || screen.w) / screen.w, MAX_FRAME_H / screen.h);
		$frame.css({ width: Math.round(screen.w * scale), height: Math.round(screen.h * scale) });
		$stage.css({ width: screen.w, height: screen.h, transform: 'scale(' + scale + ')' });

		var hv = ANCHORS[value(device, 'anchor', 'center-right')] || [100, 50];
		var max = parseFloat(value(device, 'max_size', '')) || 0;
		var opacity = parseFloat(value(device, 'opacity', '100'));
		var hidden = value(device, 'display', 'show') === 'hide';
		var mode = value(device, 'mode', 'spin');
		var st = el.style;

		st.setProperty('--wpai-h', hv[0]);
		st.setProperty('--wpai-v', hv[1]);
		st.setProperty('--wpai-x', length(resolve(device, 'x'), screen, '0px'));
		st.setProperty('--wpai-y', length(resolve(device, 'y'), screen, '0px'));
		st.setProperty('--wpai-w', length(resolve(device, 'size'), screen, '40%'));
		st.setProperty('--wpai-maxw', max > 0 ? max + 'px' : 'none');
		st.setProperty('--wpai-o', Math.max(0, Math.min(100, isNaN(opacity) ? 100 : opacity)) / 100);
		st.setProperty('--wpai-d', hidden ? 'none' : 'block');
		st.setProperty('--wpai-anim', (mode === 'spin' || mode === 'both') ? 'wpai-spin' : 'none');
		st.setProperty('--wpai-spin', (parseFloat(value(device, 'spin_duration', '60')) || 60) + 's');
		st.setProperty('--wpai-dir', value(device, 'spin_direction', 'cw') === 'ccw' ? 'reverse' : 'normal');
		st.setProperty('--wpai-z', value(device, 'layer', 'behind') === 'above' ? 5 : -1);
		$stage.toggleClass('is-clipped', value(device, 'clip', '1') === '1');
		$preview.toggleClass('is-hidden', hidden);

		// Wander: restart only when its own values or the screen change.
		var wanders = mode === 'wander' || mode === 'both';
		var a = parseFloat(value(device, 'wander_min', '25')) || 25;
		var b = parseFloat(value(device, 'wander_max', '45')) || 45;
		var o = {
			x: parseFloat(value(device, 'wander_x', '0')) || 0,
			y: parseFloat(value(device, 'wander_y', '0')) || 0,
			min: Math.min(a, b),
			max: Math.max(a, b)
		};
		var key = wanders ? [device, o.x, o.y, o.min, o.max].join('|') : '';
		if (key !== driftKey) {
			if (drift) { drift.stop(); drift = null; }
			driftKey = key;
			if (wanders && window.WPAnimatedImage) {
				drift = window.WPAnimatedImage.wander(el, $stage[0], o);
			}
		}
	}

	/* ---------- Controls ---------- */

	// A field's own icons: that screen everywhere, then this field's value focused.
	$editor.on('click', '.wpai-devs__btn', function () {
		setDevice(this.getAttribute('data-device'), $(this).closest('.wpai-ctl'));
	});
	$editor.on('click', '.wpai-switch__btn', function () {
		setDevice(this.getAttribute('data-device'));
	});

	// A unit picked while the number is still inherited: keep that number, now with this unit.
	// "input" too: it fires before "change", and the refresh it starts would put the inherited unit back.
	$editor.on('input change', '.wpai-dev select', function () {
		var $d = $(this).closest('.wpai-dev');
		var dev = $d.attr('data-device');
		var $num = $d.find('input[type="number"]');
		if (PARENT[dev] && $.trim($num.val()) === '') {
			var inh = resolve(PARENT[dev], $d.closest('.wpai-ctl').attr('data-key'));
			if (inh) { $num.val(inh.v); }
		}
	});

	// Opacity slider → its screen's number.
	$editor.on('input', '.wpai-dev input[type="range"]', function () {
		$(this).closest('.wpai-dev').find('input[type="number"]').val(this.value);
		update();
	});

	$editor.on('input change', '.wpai-dev input, .wpai-dev select', function (e) {
		if (e.target.type === 'range') { return; }
		update();
	});

	$('#wpai-bg-toggle').on('click', function () { $preview.toggleClass('is-dark'); });
	$(window).on('resize', function () {
		clearTimeout(update.timer);
		update.timer = setTimeout(update, 100);
	});
	// Meta box opened / closed or moved: the preview width changed.
	$(document).on('postbox-toggled postbox-moved', function () { setTimeout(update, 50); });

	/* ---------- Image ---------- */

	var media = null;

	function setImage(full, thumb) {
		$('#wpai-image-thumb').attr('src', thumb || '');
		$('.wpai-image').toggleClass('has-image', !!full);
		$preview.toggleClass('has-image', !!full);
		if (el) { $(el).find('img').attr('src', full || ''); }
	}

	function pick(e) {
		e.preventDefault();
		if (!window.wp || !wp.media) { return; }
		if (!media) {
			media = wp.media({
				title: i18n.choose,
				button: { text: i18n.use },
				library: { type: 'image' },
				multiple: false
			});
			media.on('select', function () {
				var a = media.state().get('selection').first().toJSON();
				var thumb = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
				$('#wpai-image-id').val(a.id);
				setImage(a.url, thumb);
			});
		}
		media.open();
	}
	$('#wpai-image-select, #wpai-image-pick').on('click', pick);

	$('#wpai-image-remove').on('click', function (e) {
		e.preventDefault();
		$('#wpai-image-id').val('');
		setImage('', '');
	});

	/* ---------- Shortcode copy ---------- */

	$('#wpai-copy').on('click', function () {
		var $btn = $(this);
		var input = document.getElementById('wpai-shortcode');
		var done = function () {
			$btn.addClass('is-copied').attr('title', i18n.copied);
			setTimeout(function () { $btn.removeClass('is-copied'); }, 1500);
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(input.value).then(done);
		} else {
			input.select();
			document.execCommand('copy');
			done();
		}
	});

	$preview.toggleClass('has-image', !!$('#wpai-image-id').val());
	setDevice(device);
})(jQuery);
