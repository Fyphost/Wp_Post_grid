# WP Post Grid

A lightweight WordPress plugin that renders a responsive **post grid** with a blue **"Pinned"** badge for sticky posts. Each card shows only the **featured image** and the **post title** — the author name and date are intentionally removed.

![Layout reference: featured image, Pinned badge, bold title only](https://via.placeholder.com/468x300?text=Post+Grid)

## Features

- Card layout: featured image on top, bold title below.
- **"Pinned" badge** shown automatically on WordPress *sticky* posts.
- **No author name and no date** rendered.
- Responsive grid (1–4 columns).
- CSS only loads on pages where the shortcode is used.
- Graceful placeholder when a post has no featured image.

## Installation

1. Copy the `wp-post-grid` folder into `wp-content/plugins/`.
2. In the WordPress admin, go to **Plugins** and activate **WP Post Grid**.
3. Add the shortcode to any page, post, or block:

```
[post_grid]
```

## Shortcode options

| Attribute        | Default  | Description                                                        |
| ---------------- | -------- | ------------------------------------------------------------------ |
| `posts_per_page` | `10`     | Number of posts to display.                                        |
| `columns`        | `1`      | Number of columns (1–4).                                           |
| `category`       | *(none)* | Filter by category slug or ID.                                     |
| `post_type`      | `post`   | Post type to query.                                                |
| `order`          | `DESC`   | Sort direction: `ASC` or `DESC`.                                   |
| `orderby`        | `date`   | Field to sort by (e.g. `date`, `title`, `menu_order`).             |
| `show_pinned`    | `yes`    | Show the "Pinned" badge on sticky posts (`yes` / `no`).            |

### Examples

```
[post_grid posts_per_page="6"]

[post_grid columns="2" category="anime"]

[post_grid posts_per_page="9" columns="3" order="ASC" show_pinned="no"]
```

## How "Pinned" works

The badge appears on posts you mark as **sticky** in WordPress
(*Post → Visibility → Stick this post to the front page*). To disable the badge
entirely, use `show_pinned="no"`.

## Customizing the look

Override the styles in your theme, for example:

```css
.wpg-pinned-badge { background: #e11d48; }   /* change badge color */
.wpg-title a      { color: #111827; }        /* change title color */
```

## License

GPL-2.0-or-later
