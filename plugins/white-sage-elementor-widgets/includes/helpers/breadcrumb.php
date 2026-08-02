<?php
/**
 * Breadcrumb renderer — ported from mosharaf-core's mosharaf_breadcrumb()
 * with no changes to the trail logic, since it never depended on ACF.
 *
 * @package WhiteSageElementorWidgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mew_render_breadcrumb' ) ) {
	/**
	 * @param array $args {
	 *     @type bool   $hide_on_front Hide entirely on the front page. Default true.
	 *     @type string $home_label    Label for the home link.
	 *     @type string $class         Extra CSS class(es) on the <nav>.
	 * }
	 */
	function mew_render_breadcrumb( $args = [] ) {
		$args = wp_parse_args( $args, [
			'hide_on_front' => true,
			'home_label'    => __( 'Home', 'white-sage-elementor-widgets' ),
			'class'         => '',
		] );

		if ( $args['hide_on_front'] && is_front_page() ) {
			return;
		}

		$classes = [ 'mew-breadcrumb' ];
		if ( ! empty( $args['class'] ) ) {
			$classes[] = $args['class'];
		}

		echo '<nav class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-label="' . esc_attr__( 'Breadcrumb', 'white-sage-elementor-widgets' ) . '">';
		echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( $args['home_label'] ) . '</a>';
		echo ' <span class="mew-breadcrumb__sep">/</span> ';

		if ( is_home() ) {
			$posts_page = get_option( 'page_for_posts' );
			echo '<span class="mew-breadcrumb__current">' . esc_html( $posts_page ? get_the_title( $posts_page ) : __( 'Blog', 'white-sage-elementor-widgets' ) ) . '</span>';

		} elseif ( is_singular( 'post' ) ) {
			$posts_page = get_option( 'page_for_posts' );
			if ( $posts_page ) {
				echo '<a href="' . esc_url( get_permalink( $posts_page ) ) . '">' . esc_html( get_the_title( $posts_page ) ) . '</a>';
			} else {
				echo '<a href="' . esc_url( home_url( '/blog/' ) ) . '">' . esc_html__( 'Blog', 'white-sage-elementor-widgets' ) . '</a>';
			}
			echo ' <span class="mew-breadcrumb__sep">/</span> ';
			echo '<span class="mew-breadcrumb__current">' . esc_html( get_the_title() ) . '</span>';

		} elseif ( is_singular( 'product' ) && function_exists( 'wc_get_page_id' ) ) {
			$shop_page_id = wc_get_page_id( 'shop' );
			if ( $shop_page_id > 0 ) {
				echo '<a href="' . esc_url( get_permalink( $shop_page_id ) ) . '">' . esc_html( get_the_title( $shop_page_id ) ) . '</a>';
				echo ' <span class="mew-breadcrumb__sep">/</span> ';
			}
			echo '<span class="mew-breadcrumb__current">' . esc_html( get_the_title() ) . '</span>';

		} elseif ( is_page() ) {
			$parents   = [];
			$parent_id = wp_get_post_parent_id( get_the_ID() );

			while ( $parent_id ) {
				$parent = get_post( $parent_id );
				if ( ! $parent ) {
					break;
				}
				$parents[] = '<a href="' . esc_url( get_permalink( $parent->ID ) ) . '">' . esc_html( get_the_title( $parent->ID ) ) . '</a>';
				$parent_id = $parent->post_parent;
			}

			foreach ( array_reverse( $parents ) as $parent_link ) {
				echo $parent_link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo ' <span class="mew-breadcrumb__sep">/</span> ';
			}

			echo '<span class="mew-breadcrumb__current">' . esc_html( get_the_title() ) . '</span>';

		} elseif ( is_category() ) {
			echo '<span class="mew-breadcrumb__current">' . wp_kses_post( single_cat_title( '', false ) ) . '</span>';

		} elseif ( is_tag() ) {
			echo '<span class="mew-breadcrumb__current">' . wp_kses_post( single_tag_title( '', false ) ) . '</span>';

		} elseif ( is_tax() ) {
			echo '<span class="mew-breadcrumb__current">' . wp_kses_post( single_term_title( '', false ) ) . '</span>';

		} elseif ( is_post_type_archive() ) {
			echo '<span class="mew-breadcrumb__current">' . wp_kses_post( post_type_archive_title( '', false ) ) . '</span>';

		} elseif ( is_search() ) {
			/* translators: %s: search query */
			echo '<span class="mew-breadcrumb__current">' . esc_html( sprintf( __( 'Search results for: %s', 'white-sage-elementor-widgets' ), get_search_query() ) ) . '</span>';

		} elseif ( is_404() ) {
			echo '<span class="mew-breadcrumb__current">' . esc_html__( '404 Not Found', 'white-sage-elementor-widgets' ) . '</span>';

		} else {
			$title = get_the_title();
			if ( $title ) {
				echo '<span class="mew-breadcrumb__current">' . esc_html( $title ) . '</span>';
			}
		}

		echo '</nav>';
	}
}
