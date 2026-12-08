<?php
/**
 * Handles AJAX & REST API "Load More / Expand All" requests securely.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_AJAX {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_route' ) );
		add_action( 'wp_ajax_uacpg_load_more', array( __CLASS__, 'handle_admin_ajax' ) );
		add_action( 'wp_ajax_nopriv_uacpg_load_more', array( __CLASS__, 'handle_admin_ajax' ) );
	}

	public static function register_rest_route() {
		register_rest_route(
			'uacpg/v1',
			'/load',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_rest' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function handle_rest( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( empty( $params ) ) {
			$params = $request->get_params();
		}

		$nonce = sanitize_text_field( $params['nonce'] ?? '' );
		if ( ! wp_verify_nonce( $nonce, 'uacpg_ajax_nonce' ) ) {
			return new WP_REST_Response( array( 'message' => __( 'Недійсний токен безпеки.', 'ua-category-posts-grid' ) ), 403 );
		}

		$result = self::process_load( $params );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), 400 );
		}

		return new WP_REST_Response( $result, 200 );
	}

	public static function handle_admin_ajax() {
		$nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) );
		if ( ! wp_verify_nonce( $nonce, 'uacpg_ajax_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Недійсний токен безпеки.', 'ua-category-posts-grid' ) ), 403 );
		}

		$raw_ids = isset( $_POST['loaded_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['loaded_ids'] ) ) : '';
		$params  = array(
			'grid_id'    => absint( $_POST['grid_id'] ?? 0 ),
			'offset'     => absint( $_POST['offset'] ?? 0 ),
			'loaded_ids' => array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ),
		);

		$result = self::process_load( $params );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Core server-authoritative post loader.
	 *
	 * @param array $params Request parameters.
	 * @return array|WP_Error
	 */
	private static function process_load( $params ) {
		$grid_id = absint( $params['grid_id'] ?? 0 );
		$offset  = absint( $params['offset'] ?? 0 );

		$grid_post = get_post( $grid_id );
		if ( ! $grid_post || UACPG_CPT::POST_TYPE !== $grid_post->post_type || 'publish' !== $grid_post->post_status ) {
			return new WP_Error( 'invalid_grid', __( 'Сітку не знайдено.', 'ua-category-posts-grid' ) );
		}

		$settings   = UACPG_CPT::get_settings( $grid_id );
		$loaded_ids = ! empty( $params['loaded_ids'] ) && is_array( $params['loaded_ids'] )
			? array_values( array_filter( array_map( 'absint', $params['loaded_ids'] ) ) )
			: array();

		$load_mode = $settings['ajax_load_mode'] ?? 'batch';
		$limit     = ( 'all' === $load_mode ) ? 50 : max( 1, min( 50, absint( $settings['ajax_step'] ?? 6 ) ) );

		$runtime = array(
			'offset_extra'    => ( 'rand' === $settings['orderby'] ) ? 0 : $offset,
			'limit_override'  => $limit,
			'need_found_rows' => true,
			'exclude_ids'     => ( 'rand' === $settings['orderby'] ) ? $loaded_ids : array(),
		);

		$query      = UACPG_Query::run( $settings, $runtime );
		$html       = '';
		$new_ids    = array();
		$count_got  = 0;

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$pid       = get_the_ID();
				$new_ids[] = $pid;
				$html     .= UACPG_Renderer::render_card( $pid, $settings );
				$count_got++;
			}
			wp_reset_postdata();
		}

		$base_offset = absint( $settings['offset'] ?? 0 );
		$total_avail = max( 0, absint( $query->found_posts ) - $base_offset );

		if ( 'rand' === $settings['orderby'] ) {
			$has_more    = $query->found_posts > $count_got;
			$next_offset = $offset + $count_got;
			$remaining   = max( 0, $query->found_posts - $count_got );
		} else {
			$next_offset = $offset + $count_got;
			$has_more    = $total_avail > $next_offset;
			$remaining   = max( 0, $total_avail - $next_offset );
		}

		return array(
			'html'        => $html,
			'has_more'    => $has_more,
			'next_offset' => $next_offset,
			'new_ids'     => $new_ids,
			'remaining'   => $remaining,
		);
	}
}
