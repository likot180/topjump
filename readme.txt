=== TopJump ===
Contributors: likoton
Tags: back to top, scroll to top, button, scroll, responsive
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0-standalone.html

A configurable "back to top" button with separate settings for desktop, tablet and phone, a live preview and autosave.

== Description ==

TopJump adds a lightweight "back to top" control to your site.

* Separate, complete configuration for PC, tablet and phone (tablet and phone can simply use the PC settings, or be set independently; changed fields are marked "overridden").
* Position (edges and corners), separate horizontal and vertical margins in px, %, em, rem, vw or vh.
* Size, rounding, opacity of the control and of the icon, solid colour or gradient, border, outer and inner shadow.
* Built-in arrow styles or your own image from the Media Library.
* Appears always, after x px or after x % of scrolling; optional auto-hide; appearing animations; hover colour and size.
* Optional label on hover or keyboard focus (off by default): a tooltip, or the control expanding into a pill that shows your own short text (or a ready-made one in the chosen language).
* Separate opacity of the control and the icon on hover (off by default).
* The icon can be enlarged on hover independently of the control (off by default); it always stays inside the control.
* Scroll speed (smooth, fast, short, instant) and click target (top of the page, start of the content, previous block).
* Exclusions: home page, posts page, search, 404, content types, archives, categories, tags, authors, selected IDs, URL patterns, logged-in users and roles.
* Live preview, presets, autosave (REST API), light/dark/system panel theme and 10 languages.
* No jQuery, no external requests, no tracking. The front-end script is about 4 KB and the markup is identical for every visitor, so page caches keep working.

== Installation ==

1. Upload the `topjump` folder to `/wp-content/plugins/`.
2. Activate the plugin and open **TopJump** in the admin menu.

== Frequently Asked Questions ==

= How is the device recognized? =

By CSS media queries on the width of the browser window (default: tablet up to 1024 px, phone up to 768 px). No user-agent sniffing is used.

= Where are the settings stored? =

In one option, `topjump_settings`, which is removed when the plugin is deleted.

== Changelog ==

= 1.1.0 =
* The icon has its own width and height (the former icon size is kept for both). "Link values" (on by default) makes the height follow the width and keeps the shape; turned off, the icon is stretched to both values.
* Optional icon color on hover or keyboard focus.

= 1.0.0 =
* First release.
