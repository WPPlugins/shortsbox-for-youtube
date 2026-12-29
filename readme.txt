=== ShortsBox for YouTube ===
Contributors: jigarkahar
Donate link: https://profiles.wordpress.org/jigarkahar/
Tags: youtube shorts, video gallery, carousel, shorts, video slider
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display responsive YouTube Shorts galleries and infinite carousels on any page with shortcode [shortsbox_shorts], popup player, and channel sync.

== Description ==

**ShortsBox for YouTube** allows you to embed and display high-performance, mobile-responsive YouTube Shorts on any WordPress site using simple shortcodes or block embeds.

Whether you run a brand channel, personal vlog, tutorial hub, or e-commerce store, this plugin helps you showcase short vertical videos with smooth horizontal carousels, responsive grid archives, lightbox popup players, interactive sorting tabs, and custom brand dot indicators.

### 🚀 Key Features

* **Visual Shortcode Builder:** Built specifically for non-technical users. Choose layouts, desktop columns, color themes, channel handles, and dots colors with live shortcode generation and 1-click copy.
* **Two Display Layouts:**
  * **Responsive Grid:** Clean rows and columns for video archives and portfolio galleries.
  * **Horizontal Carousel Shelf:** Smooth sliding shelf with drag/swipe support, next/previous arrow navigation, and glowing active dot pagination.
* **Auto-Fetch by Channel:** Enter any public channel handle (e.g., `@WordPress` or channel URL) to automatically load and cache their latest YouTube Shorts feed.
* **Handpicked Video IDs:** Display specific videos by providing comma-separated YouTube IDs (e.g., `ids="kJQP7kiw5Fk, 9bZkp7q19f0"`).
* **Popup Lightbox Player:** Opens full-screen portrait 9:16 vertical video player with Autoplay, Close button, and Previous/Next short navigation.
* **Interactive Sorting Tabs:** Allows visitors to filter shorts by **Latest**, **Popular** (highest views count), or **Oldest** without page reloads.
* **Custom Brand Accent Colors:** Customize active expanding pill dots with brand colors (`dots_color="#ff0000"`, `#2563eb`, `#10b981`, etc.).
* **Channel Link Heading:** Add custom showcase headings (e.g. `title="WordPress Shorts"`) that link directly to your official YouTube channel.
* **Zero jQuery Frontend Dependency:** Ultra-fast, lightweight vanilla CSS and JavaScript ensures zero bloat and high Google PageSpeed scores.
* **Page Builder Friendly:** Fully compatible with Gutenberg Block Editor, Elementor, Divi, Beaver Builder, and Classic Editor.

== Installation ==

### Automatic Installation (Recommended)
1. In your WordPress Admin, go to **Plugins > Add New**.
2. Search for `ShortsBox for YouTube`.
3. Click **Install Now** and then **Activate**.

### Manual Installation
1. Download the `shortsbox-for-youtube.zip` file.
2. In WordPress Admin, navigate to **Plugins > Add New > Upload Plugin**.
3. Select the zip file and click **Install Now**.
4. Activate the plugin through the **Plugins** menu in WordPress.

== Frequently Asked Questions ==

= How do I display YouTube Shorts on a page? =
Simply paste the shortcode `[shortsbox_shorts channel="@YourChannel"]` into any Gutenberg Shortcode block, Elementor Shortcode widget, or page content.

= Can I display shorts from any YouTube channel? =
Yes! You can specify any public YouTube handle such as `channel="@WordPress"` or full URL `channel="https://www.youtube.com/@WordPress/shorts"`.

= How do I change between Grid and Carousel slider? =
Use the `layout` attribute:
* Grid: `[shortsbox_shorts channel="@WordPress" layout="grid"]`
* Carousel: `[shortsbox_shorts channel="@WordPress" layout="carousel"]`

= How do I customize the dots indicator color? =
Use the `dots_color` attribute with any hex color code:
`[shortsbox_shorts channel="@WordPress" layout="carousel" dots_color="#2563eb"]`

= How do I link the section title to my YouTube channel? =
Add `title` and `title_link="channel"`:
`[shortsbox_shorts channel="@WordPress" title="Follow Us on YouTube" title_link="channel"]`

= Does this plugin require a YouTube API Key? =
No API key is required! The plugin fetches public oEmbed and metadata feeds automatically with built-in caching for optimal site speed.

== Shortcode Attributes Reference ==

* `channel` - Channel handle (e.g. `@WordPress`) or full channel URL.
* `ids` - Comma-separated YouTube video IDs.
* `layout` - `grid` or `carousel` (default: `grid`).
* `columns` - Number of columns on desktop: `2`, `3`, `4`, `5`, `6` (default: `5`).
* `limit` - Number of shorts to load initially (default: `10`, use `-1` for all).
* `title` - Heading title displayed above showcase.
* `title_link` - Action when heading title is clicked: `channel` (default) or `none`.
* `title_action` - Action when video card title is clicked: `modal` (popup player), `channel`, or `youtube`.
* `indicator` - Carousel indicator: `dots` (default), `progress`, `scrollbar`, or `none`.
* `dots_color` - Hex color code for carousel active dot (e.g. `#ff0000`).
* `theme` - `light` (default) or `dark`.
* `filter` - Show filter tabs: `yes` (default) or `no`.
* `infinite_scroll` - Auto-load next batch: `yes` (default) or `no`.

== Screenshots ==

1. Visual Shortcode Builder with step-by-step guidance and 1-click copy.
2. Front-end 5-Column Responsive Grid with Latest, Popular, and Oldest filter tabs.
3. Front-end Horizontal Infinite Carousel shelf with glowing pill dots.
4. Vertical 9:16 Lightbox Popup Video Player with previous and next navigation.
5. Ready-to-Use Shortcode Recipes and one-click demo data importer.

== Changelog ==

= 1.2.0 =
* Added guided 5-step visual shortcode builder in WordPress admin.
* Added custom brand dots accent color support via `dots_color`.
* Added section heading with 1-click channel link navigation.
* Enhanced infinite carousel looping buffer normalization.
* Improved security sanitization and WordPress Coding Standards compliance.
* Added full PHPUnit automated test suite.

= 1.1.0 =
* Added expanding pill dots indicator with touch and mouse drag scrolling.
* Added sorting filter tabs (Latest, Popular, Oldest).
* Added 1-click demo sample shorts importer.

= 1.0.0 =
* Initial release of YouTube Shorts Showcase.

== Upgrade Notice ==

= 1.2.0 =
Upgrade to 1.2.0 for the redesigned visual admin generator, custom carousel dots color picker, and channel navigation links.
