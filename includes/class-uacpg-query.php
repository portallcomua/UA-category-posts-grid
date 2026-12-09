<?php
/**
 * Handles WP_Query construction and optional transient caching.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Query {

	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'flush_all_cache' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_all_cache' ) );
	}

	/**
	 * Build WP_Query for initial render or AJAX load more.
	 *
	 * @param array $settings    Sanitized grid settings.
	 * @param array $runtime     Runtime arguments: offset_extra, limit_override, exclude_ids, need_found_rows.
	 * @return WP_Query
	 */
	public static function run( $settings, $runtime = array() ) {
		$initial_count = UACPG_CPT::get_initial_posts_count( $settings );
		$limit         = isset( $runtime['limit_override'] ) ? max( 1, absint( $runtime['limit_override'] ) ) : $initial_count;
		$base_offset   = absint( $settings['offset'] ?? 0 );
		$extra_offset  = absint( $runtime['offset_extra'] ?? 0 );
		$total_offset  = $base_offset + $extra_offset;

		$need_found_rows = ! empty( $runtime['need_found_rows'] ) || ( in_array( ( $settings['view_all_action'] ?? 'self' ), array( 'ajax', 'pagination' ), true ) && ! empty( $settings['show_view_all'] ) );

		$post_type = ! empty( $settings['post_type'] ) ? sanitize_key( $settings['post_type'] ) : 'post';
		if ( 'post' !== $post_type && ! uacpg_is_pro() ) {
			$post_type = 'post';
		}

		$args = array(
			'post_type'           => $post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'offset'              => $total_offset,
			'orderby'             => $settings['orderby'] ?? 'date',
			'order'               => $settings['order'] ?? 'DESC',
			'ignore_sticky_posts' => ! empty( $settings['ignore_sticky'] ) ? 1 : 0,
			'no_found_rows'       => ! $need_found_rows,
			'suppress_filters'    => false,
		);

		// Categories filtering.
		$tax_query = array();
		if ( ! empty( $settings['categories'] ) && 'post' === $post_type ) {
			$operator    = ( 'AND' === ( $settings['tax_relation'] ?? 'IN' ) ) ? 'AND' : 'IN';
			$tax_query[] = array(
				'taxonomy'         => 'category',
				'field'            => 'term_id',
				'terms'            => array_map( 'absint', $settings['categories'] ),
				'include_children' => ! empty( $settings['include_children'] ),
				'operator'         => $operator,
			);
		}

		if ( ! empty( $settings['exclude_categories'] ) && 'post' === $post_type ) {
			$tax_query[] = array(
				'taxonomy'         => 'category',
				'field'            => 'term_id',
				'terms'            => array_map( 'absint', $settings['exclude_categories'] ),
				'include_children' => ! empty( $settings['include_children'] ),
				'operator'         => 'NOT IN',
			);
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$args['tax_query'] = $tax_query;
		}

		// Excluded posts.
		$exclude_ids = array();
		if ( ! empty( $settings['exclude_posts'] ) ) {
			$parsed      = array_filter( array_map( 'absint', explode( ',', $settings['exclude_posts'] ) ) );
			$exclude_ids = array_merge( $exclude_ids, $parsed );
		}

		if ( ! empty( $settings['exclude_current'] ) && is_singular() ) {
			$current_id = get_queried_object_id();
			if ( $current_id ) {
				$exclude_ids[] = $current_id;
			}
		}

		if ( ! empty( $runtime['exclude_ids'] ) && is_array( $runtime['exclude_ids'] ) ) {
			$exclude_ids = array_merge( $exclude_ids, array_map( 'absint', $runtime['exclude_ids'] ) );
		}

		$exclude_ids = array_values( array_unique( array_filter( $exclude_ids ) ) );
		if ( ! empty( $exclude_ids ) ) {
			$args['post__not_in'] = $exclude_ids;
		}

		$args = apply_filters( 'uacpg_query_args', $args, $settings, $runtime );

		return new WP_Query( $args );
	}

	/**
	 * Flush cached HTML transients for grids.
	 */
	public static function flush_all_cache() {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_uacpg_grid_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_uacpg_grid_' ) . '%'
			)
		);
	}
}
