/* WP Animated Image — front end.
 * Moves each .wpai[data-wpai] into its container (the nearest row / section,
 * or the container selector), shows it, runs "wander" and "clip" for the
 * current screen (data-wpai-screens) and pauses everything while the
 * container is off screen. Spin and everything else is CSS. No dependencies. */
(function () {
	'use strict';

	var ROWS = '.vc_row, .wpb_row, .wd-section, .elementor-section, .e-con, .wp-block-cover, .wp-block-group, section';
	var mm = window.matchMedia ? function (q) { return window.matchMedia(q); } : null;
	var reduce = !!(mm && mm('(prefers-reduced-motion: reduce)').matches);
	var mqTablet = mm ? mm('(max-width: 1024px)') : null;
	var mqMobile = mm ? mm('(max-width: 767px)') : null;

	function rand(a, b) { return a + Math.random() * (b - a); }
	// Two decimals: whole-pixel steps would make a slow drift judder.
	function shift(p) { return 'translate3d(' + p.x.toFixed(2) + 'px,' + p.y.toFixed(2) + 'px,0)'; }

	function screen() {
		if (mqMobile && mqMobile.matches) { return 'mobile'; }
		if (mqTablet && mqTablet.matches) { return 'tablet'; }
		return 'desktop';
	}

	function onScreenChange(fn) {
		[mqTablet, mqMobile].forEach(function (mq) {
			if (!mq) { return; }
			if (mq.addEventListener) { mq.addEventListener('change', fn); } else if (mq.addListener) { mq.addListener(fn); }
		});
	}

	/**
	 * Slow random drift of .wpai__move inside the host.
	 * o: { x, y } = range in % of the host size, { min, max } = seconds per move.
	 * Returns { pause, play, stop } or null.
	 */
	function wander(el, host, o) {
		var move = el.querySelector('.wpai__move');
		if (!move || typeof move.animate !== 'function') { return null; }

		var cur = { x: 0, y: 0 };
		var anim = null;
		var paused = false;
		var stopped = false;

		function next() {
			if (stopped) { return; }
			// offsetWidth: layout size, not scaled by transforms (the editor preview is scaled).
			var to = {
				x: rand(-1, 1) * o.x / 100 * host.offsetWidth,
				y: rand(-1, 1) * o.y / 100 * host.offsetHeight
			};
			// The finished move ends where this one starts: drop it, so no filled animations pile up.
			if (anim) { anim.onfinish = null; anim.cancel(); }
			anim = move.animate(
				[{ transform: shift(cur) }, { transform: shift(to) }],
				// A gentle sine curve: no sudden starts and stops between moves.
				{ duration: rand(o.min, o.max) * 1000, easing: 'cubic-bezier(.45,.05,.55,.95)', fill: 'forwards' }
			);
			cur = to;
			anim.onfinish = next;
			if (paused) { anim.pause(); }
		}
		next();

		return {
			pause: function () { paused = true; if (anim) { anim.pause(); } },
			play: function () { paused = false; if (anim) { anim.play(); } },
			stop: function () {
				stopped = true;
				if (anim) { anim.onfinish = null; anim.cancel(); }
				if (move.getAnimations) { move.getAnimations().forEach(function (a) { a.cancel(); }); }
				move.style.transform = '';
			}
		};
	}

	function hostOf(el) {
		var start = el.parentElement;
		var sel = el.getAttribute('data-wpai-container');
		var host = null;
		if (!start) { return null; }
		if (sel) {
			try { host = start.closest(sel); } catch (e) { host = null; }
		}
		return host || start.closest(ROWS) || start;
	}

	function setup(el) {
		if (el.wpaiReady) { return; }
		el.wpaiReady = true;

		var screens = {};
		try { screens = JSON.parse(el.getAttribute('data-wpai-screens') || '{}'); } catch (e) { screens = {}; }

		var host = hostOf(el);
		if (!host) { return; }
		if (el.parentElement !== host) { host.insertBefore(el, host.firstChild); }

		if (window.getComputedStyle(host).position === 'static') { host.classList.add('wpai-host--relative'); }
		host.classList.add('wpai-host');

		var drift = null;
		var driftKey = '';
		var visible = true;

		function apply() {
			var cfg = screens[screen()] || screens.desktop || {};
			host.classList.toggle('wpai-host--clip', !!cfg.clip);

			var w = (!reduce && cfg.w) ? cfg.w : null;
			var key = w ? w.join(',') : '';
			if (key === driftKey) { return; }
			if (drift) { drift.stop(); drift = null; }
			driftKey = key;
			if (w) {
				drift = wander(el, host, { x: w[0], y: w[1], min: w[2], max: w[3] });
				if (drift && !visible) { drift.pause(); }
			}
		}

		apply();
		onScreenChange(apply);

		el.style.display = '';
		el.classList.add('is-ready');

		// Nothing moves while the section is off screen.
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				visible = entries[entries.length - 1].isIntersecting;
				el.classList.toggle('is-paused', !visible);
				if (drift) { if (visible) { drift.play(); } else { drift.pause(); } }
			}).observe(host);
		}
	}

	function init() {
		Array.prototype.forEach.call(document.querySelectorAll('.wpai[data-wpai]'), setup);
	}

	window.WPAnimatedImage = { wander: wander, setup: setup, init: init };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
