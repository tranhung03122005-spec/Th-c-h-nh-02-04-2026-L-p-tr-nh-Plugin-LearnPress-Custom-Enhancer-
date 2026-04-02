=== LP Course UX Toolkit ===
Contributors: openai
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Custom LearnPress helper plugin that adds:
1. A small top notification bar on single course pages.
2. The shortcode [lp_course_info id="123"] to show lessons, duration, and status.
3. Automatic CSS branding for Enroll and Finish Course buttons.

== Installation ==
1. Make sure LearnPress is already active.
2. Upload the plugin zip in WordPress Admin > Plugins > Add New > Upload Plugin.
3. Activate the plugin.
4. Use the shortcode [lp_course_info id="123"] in any page or post.

== Notes ==
- The shortcode can also detect the current course automatically when used directly inside a single course page.
- Button colors are injected automatically through inline CSS after the frontend stylesheet is loaded.
