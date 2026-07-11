<?php
/**
 * Plugin Name:       WP Post Grid
 * Plugin URI:        https://github.com/Fyphost/Wp_Post_grid
 * Description:       A responsive post grid with a "Pinned" badge for sticky posts. Displays featured image and title only (no author name or date).
 * Version:           1.0.1
 * Author:            Fyphost
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-post-grid
 *
 * Usage: [post_grid posts_per_page="10" columns="1" category="" show_pinned="yes"]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'WP_POST_GRID_VERSION', '1.0.1' );
define( 'WP_POST_GRID_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_POST_GRID_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Register and enqueue front-end styles.
 * The stylesheet is only added to the page when the shortcode is rendered.
 */
function wp_post_grid_register_assets() {
	wp_register_style(
		'wp-post-grid',
		WP_POST_GRID_URL . 'assets/post-grid.css',
		array(),
		WP_POST_GRID_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'wp_post_grid_register_assets' );

/**
 * Build the "Pinned" badge markup.
 *
 * @return string
 */
function wp_post_grid_pinned_badge() {
	$icon = '<svg class="wpg-pin-icon" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
		. '<path d="M14.12 2.29a1 1 0 0 1 1.41 0l6.18 6.18a1 1 0 0 1 0 1.41l-2.6 2.6a1 1 0 0 1-1.06.23l-2.2-.79-3.3 3.3.79 2.2a1 1 0 0 1-.23 1.06l-2.6 2.6a1 1 0 0 1-1.41 0l-2.83-2.83-4.24 4.24a1 1 0 0 1-1.41-1.41l4.24-4.24-2.83-2.83a1 1 0 0 1 0-1.41l2.6-2.6a1 1 0 0 1 1.06-.23l2.2.79 3.3-3.3-.79-2.2a1 1 0 0 1 .23-1.06l2.6-2.6z"/>'
		. '</svg>';

	return '<span class="wpg-pinned-badge">' . $icon . '<span class="wpg-pinned-text">'
		. esc_html__( 'Pinned', 'wp-post-grid' ) . '</span></span>';
}

/**
 * Render a single post card.
 *
 * @param bool $is_pinned Whether to show the pinned badge on this card.
 * @return string
 */
function wp_post_grid_render_card( $is_pinned = false ) {
	$permalink = get_permalink();
	$title     = get_the_title();

	// Featured image, with a graceful fallback placeholder.
	if ( has_post_thumbnail() ) {
		$thumb = get_the_post_thumbnail(
			get_the_ID(),
			'large',
			array(
				'class'   => 'wpg-thumb',
				'loading' => 'lazy',
				'alt'     => esc_attr( $title ),
			)
		);
	} else {
		$thumb = '<div class="wpg-thumb wpg-thumb--placeholder" aria-hidden="true"></div>';
	}

	$badge = $is_pinned ? wp_post_grid_pinned_badge() : '';

	ob_start();
	?>
	<article class="wpg-card<?php echo $is_pinned ? ' wpg-card--pinned' : ''; ?>">
		<a class="wpg-media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markup. ?>
			<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markup. ?>
		</a>
		<div class="wpg-body">
			<h2 class="wpg-title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
			</h2>
			<?php /* Author name and date intentionally removed per design. */ ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * The [post_grid] shortcode callback.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function wp_post_grid_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'posts_per_page' => 10,
			'columns'        => 1,
			'category'       => '',
			'post_type'      => 'post',
			'order'          => 'DESC',
			'orderby'        => 'date',
			'show_pinned'    => 'yes',
		),
		$atts,
		'post_grid'
	);

	wp_enqueue_style( 'wp-post-grid' );

	$columns     = max( 1, min( 4, absint( $atts['columns'] ) ) );
	$show_pinned = 'yes' === strtolower( $atts['show_pinned'] );
	$paged       = max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : get_query_var( 'page' ) );

	$sticky = get_option( 'sticky_posts' );

	$query_args = array(
		'post_type'           => sanitize_key( $atts['post_type'] ),
		'posts_per_page'      => absint( $atts['posts_per_page'] ),
		'order'               => in_array( strtoupper( $atts['order'] ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $atts['order'] ) : 'DESC',
		'orderby'             => sanitize_key( $atts['orderby'] ),
		'paged'               => $paged,
		'ignore_sticky_posts' => false, // Let sticky posts float to the top.
	);

	if ( '' !== $atts['category'] ) {
		// Accept either a category slug or ID.
		if ( is_numeric( $atts['category'] ) ) {
			$query_args['cat'] = absint( $atts['category'] );
		} else {
			$query_args['category_name'] = sanitize_title( $atts['category'] );
		}
	}

	$grid = new WP_Query( $query_args );

	if ( ! $grid->have_posts() ) {
		return '<p class="wpg-empty">' . esc_html__( 'No posts found.', 'wp-post-grid' ) . '</p>';
	}

	ob_start();
	echo '<div class="wpg-grid wpg-cols-' . esc_attr( $columns ) . '">';

	while ( $grid->have_posts() ) {
		$grid->the_post();
		$is_pinned = $show_pinned && is_array( $sticky ) && in_array( get_the_ID(), $sticky, true );
		echo wp_post_grid_render_card( $is_pinned ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated markup.
	}

	echo '</div>';

	wp_reset_postdata();

	return ob_get_clean();
}
add_shortcode( 'post_grid', 'wp_post_grid_shortcode' );
