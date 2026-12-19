=== WP Animated Image ===
Contributors: andrusi4ka
Tags: animation, decoration, rotate, wpbakery, background
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Decorative animated images for page sections: spin, wander or both, with every setting per screen.

== Description ==

WP Animated Image adds an "Animated images" menu where you create animations — an image from the media library that spins, drifts slowly around or both — and show them in any row or section with `[wp_animated_image id="123"]` or the "Animated image" WPBakery element.

* Spin (one turn in N seconds, clockwise or not), Wander (a slow random drift within a range), both, or Static.
* Position by an anchor (3 × 3 points) and an offset in px, %, vw or vh; width with a max width; opacity.
* Behind or above the section's content; cut off at the section's edges or let out.
* Every setting per screen — desktop, tablet (≤ 1024 px), mobile (≤ 767 px) — with small device icons on each field, as in WP Swiper: tablet and mobile inherit what they do not set. Hide the image on a screen, or stop it moving there.
* Live preview as on a desktop, tablet or phone.
* No dependencies on the site (no jQuery, no GSAP): the turn is CSS, the drift the Web Animations API; both run on the GPU, smooth in Firefox too. Paused while the section is off screen; respects "reduce motion".

Bundles [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5 (MIT).

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

== Installation ==

1. Download `wp-animated-image.zip` from the latest release on https://github.com/Andrusi4ka/WP-Animated-Image/releases.
2. In WordPress go to Plugins > Add New > Upload Plugin, upload the zip and activate it.
3. Go to Animated images > Add animation, choose the image and the settings, publish.
4. Put the shortcode from the "Insert" box into the row the image should move in, or add the "Animated image" element in WPBakery.

Newer releases then show up under Plugins as regular updates.

== Frequently Asked Questions ==

= How do I turn it off on tablets and phones? =

Display > "Show on this screen": click the tablet icon, then Hide. Phones inherit it; to show it on phones again, click the phone icon and pick Show.

= What happens when I delete the plugin? =

Deactivate it, then Delete under Plugins: its animations and settings are removed. The images stay in the media library.

== Changelog ==

= 1.3.0 =
* Reports to Relevant: the site tells Relevant AS which version of WP Animated Image it has and when it is installed, updated, switched on or off or deleted, so Relevant knows where an update is needed, and can update it from afar. No images or animations are sent; what is sent is listed in the plugin's description. The animations work as before.
* Updates: the site reads one small file of the latest release instead of asking GitHub's API, which allows few requests from one server. No more "Could not determine if updates are available" (HTTP status code: 403) where many sites or plugins share a server. This update itself may still meet it once: try again an hour later.

= 1.2.0 =
* Updates from GitHub releases under Plugins (Update now, auto-updates).
* Per-field device icons (desktop / tablet / mobile), as in WP Swiper.
* Deleting the plugin also removes its stored update check.

= 1.1.0 =
* Every setting per screen; compact editor; smoother animation in Firefox.

= 1.0.0 =
* First version.
