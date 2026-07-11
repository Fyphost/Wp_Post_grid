# WP Post Grid

A modern, **theme-proof** WordPress post grid. Renders posts as clean cards showing only the **featured image** and **title** — the author name and date are intentionally removed. Sticky posts get a blue **"Pinned"** badge.

Built to survive aggressive themes (Astra, GeneratePress, Twenty\*): all styles are scoped under `.wpg` with a local reset, so the theme can't leak underlines, bullets, colours or margins into the grid.

## Preview it in 10 seconds (no WordPress needed)

Open **`demo/index.html`** in any browser. It uses the *real* plugin CSS/JS and includes live controls to switch between:

- **Layout:** Card vs. Overlay (poster) style
- **Columns:** Auto / 1 / 2 / 3 / 4
- **Excerpt:** on/off
- **Dark mode:** on/off

The demo also shows the placeholder that appears when a post has no featured image.

## Features

- Two layouts: **`card`** (image on top, title below) and **`overlay`** (title over the poster with a gradient scrim).
- **"Pinned" badge** on WordPress sticky posts.
- **No author name, no date.**
- Truly responsive: `columns="auto"` fills the available width; fixed 1–4 columns also supported; collapses cleanly on mobile.
- Optional **excerpt**, **pagination**, and **dark mode**.
- Smooth image fade-in, hover zoom, and a graceful gradient placeholder for missing/broken images.
- Works as a **shortcode** *and* a **block** ("WP Post Grid").
- Styles/scripts load only on pages that use the grid.
- Accessible: semantic list roles, `aria-label`s, respects `prefers-reduced-motion`.

## Installation

1. Zip the `wp-post-grid` folder (the folder that contains `wp-post-grid.php`).
2. In WordPress admin: **Plugins → Add New → Upload Plugin**, choose the zip, install, and **Activate**.
3. Add the shortcode to any page/post, or insert the **WP Post Grid** block.

> Updating from an older version? Delete the old plugin first (this does **not** delete your posts), upload the new one, then hard-refresh (Ctrl/Cmd+Shift+R) and clear any caching plugin.

## Usage

```
[post_grid]
```

### Common examples

```
[post_grid columns="3"]                          Three-column card grid
[post_grid columns="auto" posts_per_page="12"]   Auto-fit responsive grid
[post_grid style="overlay" columns="4"]          Poster/overlay style
[post_grid columns="1"]                           Single-column feed (like the reference)
[post_grid category="anime" excerpt="yes"]       Filter + show excerpt
[post_grid dark="yes" pagination="yes"]           Dark theme + pagination
```

## Shortcode options

| Attribute        | Default   | Description                                                        |
| ---------------- | --------- | ------------------------------------------------------------------ |
| `columns`        | `auto`    | `auto`, `1`, `2`, `3`, or `4`.                                     |
| `style`          | `card`    | `card` or `overlay`.                                               |
| `posts_per_page` | `12`      | Number of posts to display.                                        |
| `category`       | *(none)*  | Category slug or ID.                                               |
| `tag`            | *(none)*  | Tag slug or ID.                                                    |
| `post_type`      | `post`    | Post type to query.                                                |
| `order`          | `DESC`    | `ASC` or `DESC`.                                                   |
| `orderby`        | `date`    | `date`, `title`, `menu_order`, `rand`, etc.                        |
| `show_pinned`    | `yes`     | Show the "Pinned" badge on sticky posts.                          |
| `pinned_label`   | `Pinned`  | Text shown in the badge.                                           |
| `excerpt`        | `no`      | Show a short excerpt under the title.                              |
| `excerpt_words`  | `22`      | Excerpt length in words.                                           |
| `image_size`     | `large`   | Any registered image size.                                        |
| `gap`            | *(theme)* | Grid gap, e.g. `20px`, `1.5rem`.                                   |
| `dark`           | `no`      | Dark card styling.                                                 |
| `pagination`     | `no`      | Show numbered pagination.                                          |
| `class`          | *(none)*  | Extra CSS class on the wrapper.                                    |

## How "Pinned" works

Mark a post as **sticky** in WordPress (*Post → Visibility → "Stick this post to the front page"*). Sticky posts float to the top and show the badge. Disable it with `show_pinned="no"`.

## Customizing

Override the CSS variables in your theme — no need to edit the plugin:

```css
.wpg {
    --wpg-accent: #e11d48;   /* badge + accent colour   */
    --wpg-radius: 12px;      /* card corner radius      */
    --wpg-title-size: 22px;  /* title font size         */
    --wpg-title-lines: 2;    /* clamp title to 2 lines  */
    --wpg-gap: 20px;         /* space between cards     */
}
```

## File structure

```
wp-post-grid/
  wp-post-grid.php        Plugin bootstrap, shortcode, block, rendering
  assets/
    post-grid.css         Scoped, theme-proof styles
    post-grid.js          Image fade-in + fallback (progressive enhancement)
demo/
  index.html              Standalone live preview (open in any browser)
```

## License

GPL-2.0-or-later
