<img src="docs/icon.svg" width="96" alt="" align="right">

# WP Animated Image

Decorative animated images for WordPress page sections: an image from the media library that spins, drifts slowly around or both, behind or above the section's content — with every setting per screen. Insert it with a shortcode or the WPBakery element.

![The animation editor: preview, Position, Size, Motion and Display, each field with its desktop / tablet / mobile icons](docs/screenshot-editor.png)

- **Motion:** Spin (one turn in N seconds, either direction), Wander (a slow random drift within a range), both, or Static.
- **Position:** an anchor (3 × 3 points) and an offset in px, %, vw or vh; width with a max width; opacity.
- **Display:** behind or above the content; cut off at the section's edges or let out; shown or hidden.
- **Per screen, as in WP Swiper:** each field has small desktop / tablet (≤ 1024 px) / mobile (≤ 767 px) icons. A click switches the whole editor and the preview to that screen. Tablet and mobile inherit what they do not set (shown in grey, with an *Inherit* choice); a green dot on an icon means that screen has a value of its own.
- **Live preview** as on a desktop, tablet or phone, on a dark or light background.
- **Light on the site:** no jQuery, no GSAP. The turn is CSS, the drift the Web Animations API; both run on the GPU, smooth in Firefox too. Paused while the section is off screen; respects *reduce motion*.

![Mobile: its own motion (Wander) and visibility, the rest inherited](docs/screenshot-mobile.png)

Requires WordPress 6.0+ and PHP 7.4+.

## Install

Download `wp-animated-image.zip` from the [latest release](https://github.com/Andrusi4ka/WP-Animated-Image/releases/latest) and upload it under **Plugins > Add New > Upload Plugin**. Newer releases then show up under **Plugins** as regular updates (*Update now*, auto-updates).

## Use

1. **Animated images > Add animation**: choose the image (SVG, PNG or WebP with a transparent background) and the settings, then publish.
2. Put the shortcode from the **Insert** box, `[wp_animated_image id="123"]`, into the row (section) the image should move in — or add the **Animated image** element in WPBakery.

The image moves in the nearest row / section around the shortcode (`.vc_row`, `.wpb_row`, `.wd-section`, `section`…), or in the block given under **Advanced > Container**.

To turn it off on tablets and phones: **Display > Show on this screen**, the tablet icon, **Hide** (phones inherit it).

## Uninstall

Deactivate, then **Delete** under Plugins: the animations, their settings and the stored update check are removed. The images stay in the media library.

## Reports to Relevant

Once a day, and when one of Relevant's plugins is installed, updated, activated, deactivated or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

See [beacon/README.md](beacon/README.md).

## Releasing a new version

1. Raise the version in `wp-animated-image.php` (the `Version:` header and `WPAI_VERSION`) and in `readme.txt` (`Stable tag:`), and add a changelog entry to `readme.txt`.
2. Commit, then tag and push:
   ```
   git tag v1.2.1
   git push origin main --tags
   ```
3. The *Release* workflow checks the syntax, checks that the three versions match the tag, builds `wp-animated-image.zip` (without the repository's dev files) and `update.json` (`.github/update-json.php`) and publishes the release with both. Sites read `update.json`, not GitHub's API, which allows only 60 requests an hour from one server. Sites see the update within about 12 hours, or at once with **Dashboard > Updates > Check again**.

A copy of the plugin that is a git working copy (its folder holds `.git`) is never offered updates, so an update cannot wipe work in progress.

## License

GPL-2.0-or-later. Bundles [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5 (MIT).
