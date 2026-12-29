# YouTube Shorts Showcase for WordPress

A lightweight, modern, and high-performance WordPress plugin to display YouTube Shorts in responsive grids, carousels, and lightbox players with filter tabs (`Latest`, `Popular`, `Oldest`), vertical cards (9:16 aspect ratio), 3-dots kebab menu actions, and instant copy/share capabilities.

---

## ✨ Features

- **Exact Visual Match**: Vertical 9:16 cards with rounded corners, play overlay, crisp typography, and 3-dots action menu (`⋮`).
- **Interactive Tabs**: Filter shorts dynamically by **Latest**, **Popular**, and **Oldest** without page reloads.
- **Shortcode Powered**: Embed anywhere using `[youtube_shorts]`.
- **Direct Video IDs / URLs**: Use `[youtube_shorts ids="id1, id2, id3"]` to display specific videos without creating posts.
- **Lightbox / Modal Player**: Click any short to open an immersive TikTok / YouTube Shorts style vertical modal video player with autoplay, loop, next/previous buttons, and keyboard controls (Arrow keys / Esc).
- **Kebab Menu (3 Dots `⋮`)**:
  - 📋 **Copy Link**: Copies the short's link to clipboard with an animated toast alert.
  - ↗️ **Open on YouTube**: Opens the video directly on YouTube.
  - 🔗 **Share**: Native Web Share API integration.
- **Custom Post Type**: Manage all shorts from WordPress Admin under **YouTube Shorts**.
- **Auto-Fetch Details**: Paste a YouTube Short URL and click **Auto-Fetch Info** to pull video ID, title, and high-res thumbnail via YouTube oEmbed without an API key!
- **1-Click Demo Importer**: Import 6 realistic WordPress & tech sample shorts in one click from the plugin settings page.
- **Visual Shortcode Generator**: Customize columns, layouts, filters, themes, and copy the shortcode in real-time.
- **Zero jQuery Dependency on Frontend**: Pure Vanilla JavaScript and CSS for maximum speed and compatibility.

---

## 🚀 Quick Start

1. Go to **Plugins** in your WordPress dashboard and ensure **YouTube Shorts Showcase** is activated.
2. In the sidebar, navigate to **YouTube Shorts > Settings & Generator**.
3. Click **Import Demo Shorts (1-Click)** to populate 6 sample shorts immediately.
4. Add the shortcode to any page:
   ```text
   [youtube_shorts]
   ```
5. Publish and view your page!

---

## 📋 Shortcode Parameters

| Parameter | Options | Default | Description |
| :--- | :--- | :--- | :--- |
| `channel` | Channel handle / URL | *empty* | Fetch shorts directly from any YouTube channel (e.g. `channel="@WordPress"` or `channel="https://www.youtube.com/@WordPress/shorts"`). |
| `ids` | Comma-separated IDs/URLs | *empty* | Show specific YouTube Shorts directly (e.g. `ids="KXTO-vFj0Jo, TfKQtNoLZZE"`). Also accepts channel handle. |
| `columns` | `1` to `6` | `5` | Number of columns on desktop (matches reference design). |
| `filter` | `yes`, `no` | `yes` | Display "Latest", "Popular", "Oldest" filter tabs. |
| `default_filter` | `latest`, `popular`, `oldest` | `latest` | Active filter tab when page loads. |
| `layout` | `grid`, `carousel` | `grid` | Grid or horizontal scrollable shelf with arrow buttons. |
| `title` | Text string | *empty* | Custom heading title displayed above the showcase (e.g. `title="WordPress Shorts"`). |
| `title_link` | `channel`, `none`, or URL | `channel` | Action on clicking the showcase title: open YouTube channel (`channel`) or static text (`none`). |
| `channel_url` | Full YouTube URL | *auto* | Custom YouTube channel URL (auto-detected if `channel` is specified). |
| `title_action` | `modal`, `channel`, `youtube` | `modal` | Action when clicking individual card titles: open popup modal (`modal`), go to YouTube channel (`channel`), or watch on YouTube (`youtube`). |
| `dots_color` | Hex color code | `#ff0000` | Custom accent color for active carousel pill dots and progress bar (e.g. `dots_color="#3b82f6"`). |
| `indicator` | `dots`, `progress`, `none`, `scrollbar` | `dots` | Carousel indicator style: interactive expanding pills (`dots`), slim progress line (`progress`), clean arrows only (`none`), or browser scrollbar (`scrollbar`). |
| `limit` | Number (e.g. `10`) | `10` | Maximum shorts to display (`-1` for all). |
| `gap` | Number in pixels | `16` | Spacing between video cards. |
| `theme` | `light`, `dark` | `light` | Light or dark theme. |
| `infinite_scroll` | `yes`, `no` | `yes` | Seamless auto-loading infinite scroll as the user scrolls down (enabled by default). |
| `category` | Category slug | *empty* | Filter shorts by category taxonomy. |
| `show_title` | `yes`, `no` | `yes` | Show or hide video title below card. |
| `show_menu` | `yes`, `no` | `yes` | Show or hide 3-dots kebab menu. |
| `autoplay` | `yes`, `no` | `yes` | Autoplay video when opened in modal. |

---

## 💡 Examples

### 1. Auto-Fetch from YouTube Channel
```text
[youtube_shorts channel="@WordPress"]
```
or with channel URL:
```text
[youtube_shorts channel="https://www.youtube.com/@WordPress/shorts"]
```

### 2. Default 5-Column Grid from Dashboard Shorts
```text
[youtube_shorts]
```

### 2. Horizontal Carousel / Shelf (with Interactive Pill Dots)
```text
[youtube_shorts layout="carousel" indicator="dots"]
```
Or with a slim progress bar:
```text
[youtube_shorts layout="carousel" indicator="progress"]
```

### 3. Custom Title with Click to YouTube Channel & Custom Dots Color
```text
[youtube_shorts channel="@WordPress" layout="carousel" title="WordPress Shorts" dots_color="#ff0000"]
```

### 4. Custom Emerald Green Dots & Direct Channel Click on Card Titles
```text
[youtube_shorts channel="@WordPress" layout="carousel" title="WordPress Community" dots_color="#10b981" title_action="channel"]
```

### 5. Display Specific YouTube Shorts by ID or URL
```text
[youtube_shorts ids="kJQP7kiw5Fk, 9bZkp7q19f0, 3jZ_aK3o2kY, 2Vv-BfVoq4g, dQw4w9WgXcQ"]
```

### 6. 4-Column Grid with Dark Theme
```text
[youtube_shorts columns="4" theme="dark"]
```

### 7. Filter by Category
```text
[youtube_shorts category="tutorials" limit="8"]
```