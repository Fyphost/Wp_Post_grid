<?php
/**
 * Plugin Name:       WP Post Grid
 * Plugin URI:        https://github.com/Fyphost/Wp_Post_grid
 * Description:       A modern, responsive, theme-proof post grid with a "Pinned" badge for sticky posts. Shows the featured image and title only (no author name or date). Provides the [post_grid] shortcode.
 * Version:           2.0.0
 * Requires at least: 5.3
 * Requires PHP:      7.0
 * Author:            Fyphost
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-post-grid
 *
 * Example: [post_grid columns="auto" style="card" posts_per_page="12"]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'WP_POST_GRID_VERSION', '2.0.0' );
define( 'WP_POST_GRID_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_POST_GRID_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Main plugin class. Encapsulates asset registration, the shortcode,
 * the Gutenberg-friendly block, and all markup rendering.
 */
final class WP_Post_Grid {

	/**
	 * Singleton instance.
	 *
	 * @var WP_Post_Grid|null
	 */
	private static $instance = null;

	/**
	 * Whether assets have been enqueued this request.
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Boot the plugin.
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( 'post_grid', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Assets
	 * ------------------------------------------------------------------ */

	/**
	 * Register (but do not enqueue) front-end assets.
	 */
	public function register_assets() {
		wp_register_style(
			'wp-post-grid',
			WP_POST_GRID_URL . 'assets/post-grid.css',
			array(),
			WP_POST_GRID_VERSION
		);

		wp_register_script(
			'wp-post-grid',
			WP_POST_GRID_URL . 'assets/post-grid.js',
			array(),
			WP_POST_GRID_VERSION,
			true
		);
	}

	/**
	 * Enqueue assets on demand (only when the grid is actually used).
	 */
	private function enqueue_assets() {
		if ( $this->assets_enqueued ) {
			return;
		}
		// register_assets runs on wp_enqueue_scripts; ensure availability if a
		// shortcode renders unusually early or in unexpected contexts.
		if ( ! wp_style_is( 'wp-post-grid', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'wp-post-grid' );
		wp_enqueue_script( 'wp-post-grid' );
		$this->assets_enqueued = true;
	}

	/* ------------------------------------------------------------------ *
	 * Block (renders through the same shortcode callback)
	 * ------------------------------------------------------------------ */

	/**
	 * Register a lightweight dynamic block so editors can drop the grid in
	 * without writing a shortcode. Silently skips on older WP.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			'wp-post-grid/grid',
			array(
				'api_version'     => 2,
				'attributes'      => array(
					'columns'        => array(
						'type'    => 'string',
						'default' => 'auto',
					),
					'style'          => array(
						'type'    => 'string',
						'default' => 'card',
					),
					'postsPerPage'   => array(
						'type'    => 'number',
						'default' => 12,
					),
					'category'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'excerpt'        => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'showPinned'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Map block attributes to the shortcode renderer.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		return $this->render_shortcode(
			array(
				'columns'        => isset( $attributes['columns'] ) ? $attributes['columns'] : 'auto',
				'style'          => isset( $attributes['style'] ) ? $attributes['style'] : 'card',
				'posts_per_page' => isset( $attributes['postsPerPage'] ) ? $attributes['postsPerPage'] : 12,
				'category'       => isset( $attributes['category'] ) ? $attributes['category'] : '',
				'excerpt'        => ! empty( $attributes['excerpt'] ) ? 'yes' : 'no',
				'show_pinned'    => isset( $attributes['showPinned'] ) && ! $attributes['showPinned'] ? 'no' : 'yes',
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Shortcode
	 * ------------------------------------------------------------------ */

	/**
	 * The [post_grid] shortcode callback.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'posts_per_page' => 12,
				'columns'        => 'auto',   // auto | 1 | 2 | 3 | 4
				'style'          => 'card',   // card | overlay
				'category'       => '',       // slug or ID
				'tag'            => '',       // slug or ID
				'post_type'      => 'post',
				'order'          => 'DESC',
				'orderby'        => 'date',
				'show_pinned'    => 'yes',
				'pinned_label'   => 'Pinned',
				'excerpt'        => 'no',     // yes | no
				'excerpt_words'  => 22,
				'image_size'     => 'large',
				'gap'            => '',        // e.g. 20px / 1.5rem
				'dark'           => 'no',      // yes | no
				'pagination'     => 'no',      // yes | no
				'class'          => '',
			),
			$atts,
			'post_grid'
		);

		$this->enqueue_assets();

		// --- Normalise attributes -------------------------------------- //
		$columns = strtolower( trim( (string) $atts['columns'] ) );
		if ( ! in_array( $columns, array( 'auto', '1', '2', '3', '4' ), true ) ) {
			$columns = 'auto';
		}

		$style       = 'overlay' === strtolower( $atts['style'] ) ? 'overlay' : 'card';
		$show_pinned = 'yes' === strtolower( $atts['show_pinned'] );
		$show_excerpt = 'yes' === strtolower( $atts['excerpt'] );
		$is_dark     = 'yes' === strtolower( $atts['dark'] );
		$do_paginate = 'yes' === strtolower( $atts['pagination'] );
		$image_size  = sanitize_key( $atts['image_size'] );
		$paged       = $this->current_page();

		// --- Build the query ------------------------------------------- //
		$query_args = array(
			'post_type'           => sanitize_key( $atts['post_type'] ),
			'posts_per_page'      => absint( $atts['posts_per_page'] ),
			'order'               => in_array( strtoupper( $atts['order'] ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $atts['order'] ) : 'DESC',
			'orderby'             => sanitize_key( $atts['orderby'] ),
			'paged'               => $paged,
			'ignore_sticky_posts' => false,
			'no_found_rows'       => ! $do_paginate,
		);

		if ( '' !== $atts['category'] ) {
			if ( is_numeric( $atts['category'] ) ) {
				$query_args['cat'] = absint( $atts['category'] );
			} else {
				$query_args['category_name'] = sanitize_title( $atts['category'] );
			}
		}

		if ( '' !== $atts['tag'] ) {
			if ( is_numeric( $atts['tag'] ) ) {
				$query_args['tag_id'] = absint( $atts['tag'] );
			} else {
				$query_args['tag'] = sanitize_title( $atts['tag'] );
			}
		}

		$grid = new WP_Query( $query_args );

		if ( ! $grid->have_posts() ) {
			return '<div class="wpg"><p class="wpg-empty">' . esc_html__( 'No posts found.', 'wp-post-grid' ) . '</p></div>';
		}

		$sticky = get_option( 'sticky_posts' );
		$sticky = is_array( $sticky ) ? $sticky : array();

		// --- Wrapper classes / inline styles --------------------------- //
		$wrap_classes = array( 'wpg', 'wpg-style-' . $style );
		if ( $is_dark ) {
			$wrap_classes[] = 'wpg-dark';
		}
		if ( '' !== trim( $atts['class'] ) ) {
			$wrap_classes[] = sanitize_html_class( $atts['class'] );
		}

		$wrap_style = '';
		if ( '' !== trim( $atts['gap'] ) ) {
			$wrap_style = ' style="--wpg-gap:' . esc_attr( $this->sanitize_css_length( $atts['gap'] ) ) . ';"';
		}

		$excerpt_words = absint( $atts['excerpt_words'] );
		$pinned_label  = sanitize_text_field( $atts['pinned_label'] );

		// --- Render ---------------------------------------------------- //
		ob_start();

		echo '<div class="' . esc_attr( implode( ' ', $wrap_classes ) ) . '"' . $wrap_style . '>'; // phpcs:ignore
		echo '<div class="wpg-grid wpg-cols-' . esc_attr( $columns ) . '" role="list">';

		while ( $grid->have_posts() ) {
			$grid->the_post();
			$is_pinned = $show_pinned && in_array( get_the_ID(), $sticky, true );
			echo $this->render_card( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				array(
					'is_pinned'     => $is_pinned,
					'pinned_label'  => $pinned_label,
					'show_excerpt'  => $show_excerpt,
					'excerpt_words' => $excerpt_words,
					'image_size'    => $image_size,
				)
			);
		}

		echo '</div>'; // .wpg-grid

		if ( $do_paginate ) {
			echo $this->render_pagination( $grid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</div>'; // .wpg

		wp_reset_postdata();

		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ *
	 * Rendering helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Render a single post card. Must be called inside the loop.
	 *
	 * @param array $args Rendering options.
	 * @return string
	 */
	private function render_card( $args ) {
		$permalink = get_permalink();
		$title     = get_the_title();
		$title     = '' !== trim( $title ) ? $title : __( '(untitled)', 'wp-post-grid' );

		// Featured image or a styled placeholder.
		if ( has_post_thumbnail() ) {
			$thumb = get_the_post_thumbnail(
				get_the_ID(),
				$args['image_size'],
				array(
					'class'   => 'wpg-thumb',
					'loading' => 'lazy',
					'alt'     => esc_attr( $title ),
				)
			);
		} else {
			$thumb = $this->placeholder_markup();
		}

		$badge = $args['is_pinned'] ? $this->pinned_badge( $args['pinned_label'] ) : '';

		$excerpt_html = '';
		if ( ! empty( $args['show_excerpt'] ) ) {
			$text = has_excerpt() ? get_the_excerpt() : wp_strip_all_tags( get_the_content() );
			$text = wp_trim_words( $text, max( 1, (int) $args['excerpt_words'] ), '&hellip;' );
			if ( '' !== trim( $text ) ) {
				$excerpt_html = '<p class="wpg-excerpt">' . esc_html( $text ) . '</p>';
			}
		}

		ob_start();
		?>
		<article class="wpg-card<?php echo $args['is_pinned'] ? ' wpg-card--pinned' : ''; ?>" role="listitem">
			<a class="wpg-media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>" tabindex="-1">
				<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<div class="wpg-body">
				<h2 class="wpg-title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
				</h2>
				<?php echo $excerpt_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php /* Author name and date are intentionally omitted per design. */ ?>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * Pinned badge markup.
	 *
	 * @param string $label Label text.
	 * @return string
	 */
	private function pinned_badge( $label ) {
		$icon = '<svg class="wpg-pin-icon" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">'
			. '<path d="M14.12 2.29a1 1 0 0 1 1.41 0l6.18 6.18a1 1 0 0 1 0 1.41l-2.6 2.6a1 1 0 0 1-1.06.23l-2.2-.79-3.3 3.3.79 2.2a1 1 0 0 1-.23 1.06l-2.6 2.6a1 1 0 0 1-1.41 0l-2.83-2.83-4.24 4.24a1 1 0 0 1-1.41-1.41l4.24-4.24-2.83-2.83a1 1 0 0 1 0-1.41l2.6-2.6a1 1 0 0 1 1.06-.23l2.2.79 3.3-3.3-.79-2.2a1 1 0 0 1 .23-1.06l2.6-2.6z"/>'
			. '</svg>';

		return '<span class="wpg-pinned-badge">' . $icon
			. '<span class="wpg-pinned-text">' . esc_html( $label ) . '</span></span>';
	}

	/**
	 * Placeholder markup for posts without a featured image.
	 *
	 * @return string
	 */
	private function placeholder_markup() {
		$icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">'
			. '<rect x="3" y="4" width="18" height="16" rx="2"/>'
			. '<circle cx="8.5" cy="9.5" r="1.6"/>'
			. '<path d="M21 16l-4.5-4.5L7 21"/>'
			. '</svg>';

		return '<span class="wpg-thumb wpg-thumb--placeholder" aria-hidden="true">' . $icon . '</span>';
	}

	/**
	 * Pagination markup.
	 *
	 * @param WP_Query $query The grid query.
	 * @return string
	 */
	private function render_pagination( $query ) {
		if ( (int) $query->max_num_pages < 2 ) {
			return '';
		}

		$links = paginate_links(
			array(
				'total'     => (int) $query->max_num_pages,
				'current'   => $this->current_page(),
				'mid_size'  => 1,
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'type'      => 'array',
			)
		);

		if ( empty( $links ) ) {
			return '';
		}

		return '<nav class="wpg-pagination" aria-label="' . esc_attr__( 'Post grid pagination', 'wp-post-grid' ) . '">'
			. implode( '', $links ) . '</nav>';
	}

	/* ------------------------------------------------------------------ *
	 * Utilities
	 * ------------------------------------------------------------------ */

	/**
	 * Resolve the current page number for pagination-aware queries.
	 *
	 * @return int
	 */
	private function current_page() {
		$paged = get_query_var( 'paged' );
		if ( ! $paged ) {
			$paged = get_query_var( 'page' );
		}
		return max( 1, (int) $paged );
	}

	/**
	 * Very small allow-list sanitiser for CSS length values (e.g. 20px, 1.5rem).
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function sanitize_css_length( $value ) {
		$value = trim( (string) $value );
		if ( preg_match( '/^\d+(\.\d+)?(px|rem|em|%|vw|vh)?$/', $value ) ) {
			return $value;
		}
		return '26px';
	}
}

WP_Post_Grid::init();
