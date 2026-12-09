<?php
/**
 * Renders post grids, individual cards, CSS variables, and conditionally enqueues assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Renderer {

	private static $instance_counter = 0;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style(
			'uacpg-grid',
			UACPG_URL . 'public/css/uacpg-grid.css',
			array(),
			UACPG_VERSION
		);

		wp_register_script(
			'uacpg-ajax',
			UACPG_URL . 'public/js/uacpg-ajax.js',
			array(),
			UACPG_VERSION,
			true
		);
	}

	/**
	 * Enqueue frontend assets only when needed.
	 *
	 * @param bool $needs_ajax Whether AJAX JS is required.
	 */
	public static function enqueue_assets( $needs_ajax = false ) {
		if ( ! wp_style_is( 'uacpg-grid', 'registered' ) ) {
			self::register_assets();
		}

		wp_enqueue_style( 'uacpg-grid' );

		if ( $needs_ajax ) {
			wp_enqueue_script( 'uacpg-ajax' );
			wp_localize_script(
				'uacpg-ajax',
				'uacpgAjaxConfig',
				array(
					'restUrl' => esc_url_raw( rest_url( 'uacpg/v1/load' ) ),
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'uacpg_ajax_nonce' ),
				)
			);
		}
	}

	/**
	 * Locate template in theme first, then plugin templates folder.
	 *
	 * @param string $template_name Template filename.
	 * @return string
	 */
	public static function locate_template( $template_name ) {
		$theme_template = locate_template( array( 'ua-category-posts-grid/' . $template_name ) );
		if ( $theme_template ) {
			return $theme_template;
		}
		return UACPG_PATH . 'templates/' . $template_name;
	}

	/**
	 * Render a saved grid preset by ID with optional shortcode attribute overrides.
	 *
	 * @param int   $grid_id   Grid CPT ID (0 for legacy inline shortcode).
	 * @param array $overrides Optional setting overrides.
	 * @param bool  $is_preview Whether rendering inside admin live preview.
	 * @return string
	 */
	public static function render_grid( $grid_id, $overrides = array(), $is_preview = false ) {
		$grid_id = absint( $grid_id );

		if ( $grid_id > 0 ) {
			$grid_post = get_post( $grid_id );
			if ( ! $grid_post || UACPG_CPT::POST_TYPE !== $grid_post->post_type ) {
				return '';
			}
			if ( ! $is_preview && 'publish' !== $grid_post->post_status ) {
				return '';
			}
			$settings = UACPG_CPT::get_settings( $grid_id );
		} else {
			$settings = wp_parse_args( $overrides, UACPG_CPT::get_defaults() );
			$settings = UACPG_CPT::sanitize_settings( $settings );
		}

		if ( $grid_id > 0 && ! empty( $overrides ) ) {
			$merged   = wp_parse_args( $overrides, $settings );
			$settings = UACPG_CPT::sanitize_settings( $merged );
		}

		$pagination_enabled = ! empty( $settings['show_view_all'] ) && 'pagination' === ( $settings['view_all_action'] ?? 'self' ) && $grid_id > 0;
		$page_key           = 'uacpg_page_' . $grid_id;
		$current_page       = $pagination_enabled ? max( 1, absint( wp_unslash( $_GET[ $page_key ] ?? 1 ) ) ) : 1;
		$initial_count      = UACPG_CPT::get_initial_posts_count( $settings );

		// Do not cache paginated output: every page has a different result set.
		$global_settings = get_option( 'uacpg_global_settings', array() );
		$cache_ttl       = absint( $global_settings['cache_ttl'] ?? 0 );
		$can_cache       = ! $is_preview && ! $pagination_enabled && $cache_ttl > 0 && 'rand' !== $settings['orderby'] && empty( $settings['exclude_current'] );

		if ( $can_cache ) {
			$cache_key   = 'uacpg_grid_' . md5( wp_json_encode( array( $grid_id, $settings, get_locale() ) ) );
			$cached_html = get_transient( $cache_key );
			if ( false !== $cached_html ) {
				$needs_ajax = ! empty( $settings['show_view_all'] ) && 'ajax' === $settings['view_all_action'] && $grid_id > 0;
				self::enqueue_assets( $needs_ajax );
				return $cached_html;
			}
		}

		$query_runtime = array(
			'need_found_rows' => $pagination_enabled,
			'offset_extra'    => $pagination_enabled ? ( $current_page - 1 ) * $initial_count : 0,
		);
		$query = UACPG_Query::run( $settings, $query_runtime );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			if ( 'hide' === $settings['empty_behavior'] ) {
				return '';
			}
			self::enqueue_assets( false );
			return '<div class="uacpg-empty">' . esc_html( $settings['empty_text'] ) . '</div>';
		}

		$base_offset    = absint( $settings['offset'] ?? 0 );
		$total_found    = max( 0, absint( $query->found_posts ) - $base_offset );
		$loaded_ids     = array();
		$cards_html     = '';

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id      = get_the_ID();
			$loaded_ids[] = $post_id;
			$cards_html  .= self::render_card( $post_id, $settings );
		}
		wp_reset_postdata();

		$has_more   = ( 'ajax' === $settings['view_all_action'] ) && ( $total_found > count( $loaded_ids ) );
		$needs_ajax = ! $is_preview && ! empty( $settings['show_view_all'] ) && 'ajax' === $settings['view_all_action'] && $grid_id > 0 && $has_more;

		$total_pages    = $pagination_enabled ? max( 1, (int) ceil( $total_found / $initial_count ) ) : 1;
		$pagination_html = '';
		if ( $pagination_enabled && $total_pages > 1 ) {
			$pagination_base  = add_query_arg( $page_key, '%#%', remove_query_arg( $page_key ) );
			$pagination_html = paginate_links( array(
				'base'      => $pagination_base,
				'format'    => '',
				'current'   => min( $current_page, $total_pages ),
				'total'     => $total_pages,
				'type'      => 'list',
				'prev_text' => __( '← Попередня', 'ua-category-posts-grid' ),
				'next_text' => __( 'Наступна →', 'ua-category-posts-grid' ),
			) );
		}

		if ( ! $is_preview ) {
			self::enqueue_assets( $needs_ajax );
		}

		self::$instance_counter++;
		$dom_id = 'uacpg-grid-' . ( $grid_id > 0 ? $grid_id : 'legacy' ) . '-' . self::$instance_counter;

		// Build View All URL for link modes.
		$view_all_url = self::resolve_view_all_url( $settings );

		ob_start();
		$template = self::locate_template( 'grid-wrapper.php' );
		include $template;
		$output = ob_get_clean();

		if ( $can_cache ) {
			set_transient( $cache_key, $output, $cache_ttl );
		}

		return $output;
	}

	/**
	 * Render a single card. Shared between initial SSR and AJAX responses.
	 *
	 * @param int   $post_id  Post ID.
	 * @param array $settings Preset settings.
	 * @return string
	 */
	public static function render_card( $post_id, $settings ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}

		$permalink   = get_permalink( $post );
		$title       = get_the_title( $post );
		$target      = ( '_blank' === ( $settings['read_more_target'] ?? '_self' ) ) ? '_blank' : '_self';
		$rel_attr    = ( '_blank' === $target ) ? 'noopener noreferrer' : '';
		$excerpt     = ! empty( $settings['show_excerpt'] ) ? self::build_excerpt( $post, $settings ) : '';
		$global_opts = get_option( 'uacpg_global_settings', array() );

		$placeholder_url = ! empty( $settings['thumb_placeholder_url'] )
			? $settings['thumb_placeholder_url']
			: ( $global_opts['default_placeholder'] ?? '' );

		ob_start();
		$template = self::locate_template( 'card-item.php' );
		include $template;
		return ob_get_clean();
	}

	/**
	 * Build UTF-8 safe excerpt trimmed by characters or words.
	 *
	 * @param WP_Post $post     Post object.
	 * @param array   $settings Preset settings.
	 * @return string
	 */
	public static function build_excerpt( $post, $settings ) {
		$source = $settings['excerpt_source'] ?? 'auto';
		$raw    = '';

		if ( 'auto' === $source && has_excerpt( $post ) ) {
			$raw = $post->post_excerpt;
		} else {
			$raw = $post->post_content;
		}

		$clean = strip_shortcodes( $raw );
		$clean = wp_strip_all_tags( $clean );
		$clean = preg_replace( '/\s+/u', ' ', trim( $clean ) );

		if ( '' === $clean ) {
			return '';
		}

		$limit  = absint( $settings['excerpt_length'] ?? 140 );
		$unit   = $settings['excerpt_unit'] ?? 'chars';
		$suffix = $settings['excerpt_suffix'] ?? '...';

		if ( 0 === $limit ) {
			return $clean;
		}

		if ( 'words' === $unit ) {
			return wp_trim_words( $clean, $limit, $suffix );
		}

		// Character-based UTF-8 trim.
		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $clean, 'UTF-8' ) <= $limit ) {
				return $clean;
			}
			$sliced = mb_substr( $clean, 0, $limit, 'UTF-8' );
			if ( ! empty( $settings['excerpt_whole_word'] ) ) {
				$last_space = mb_strrpos( $sliced, ' ', 0, 'UTF-8' );
				if ( false !== $last_space && $last_space > 0 ) {
					$sliced = mb_substr( $sliced, 0, $last_space, 'UTF-8' );
				}
			}
			return rtrim( $sliced, " \t\n\r\0\x0B.,;:!?" ) . $suffix;
		}

		if ( strlen( $clean ) <= $limit ) {
			return $clean;
		}
		return substr( $clean, 0, $limit ) . $suffix;
	}

	/**
	 * Resolve URL for "View All" link modes.
	 *
	 * @param array $settings Preset settings.
	 * @return string
	 */
	public static function resolve_view_all_url( $settings ) {
		if ( 'custom' === ( $settings['view_all_url_mode'] ?? 'auto' ) && ! empty( $settings['view_all_custom_url'] ) ) {
			return $settings['view_all_custom_url'];
		}

		// Prefer the configured blog/posts page over a category archive.
		$posts_page_id = get_option( 'page_for_posts' );
		if ( $posts_page_id ) {
			return get_permalink( $posts_page_id );
		}

		// Many sites use a normal page with the "blog" slug and embed this grid there.
		$blog_page = get_page_by_path( 'blog', OBJECT, 'page' );
		if ( $blog_page instanceof WP_Post ) {
			return get_permalink( $blog_page );
		}

		if ( ! empty( $settings['categories'] ) && is_array( $settings['categories'] ) ) {
			$first_cat = absint( $settings['categories'][0] );
			$link      = get_category_link( $first_cat );
			if ( ! is_wp_error( $link ) && $link ) {
				return $link;
			}
		}

		return home_url( '/' );
	}

	/**
	 * Build inline CSS custom properties string for a specific grid wrapper.
	 *
	 * @param array $settings Preset settings.
	 * @return string
	 */
	public static function build_inline_vars( $settings ) {
		$vars = array(
			'--uacpg-cols-desktop' => max( 1, absint( $settings['cols_desktop'] ?? 3 ) ),
			'--uacpg-cols-tablet'  => max( 1, absint( $settings['cols_tablet'] ?? 2 ) ),
			'--uacpg-cols-mobile'  => max( 1, absint( $settings['cols_mobile'] ?? 1 ) ),
			'--uacpg-gap'          => absint( $settings['gap'] ?? 24 ) . 'px',
			'--uacpg-thumb-height' => absint( $settings['thumb_height'] ?? 200 ) . 'px',
			'--uacpg-thumb-fit'    => ( 'contain' === ( $settings['thumb_fit'] ?? 'cover' ) ) ? 'contain' : 'cover',
		);

		$ratio = $settings['thumb_ratio'] ?? '16/9';
		if ( ! in_array( $ratio, array( 'auto', 'fixed' ), true ) ) {
			$vars['--uacpg-thumb-ratio'] = $ratio;
		}

		if ( empty( $settings['use_theme_styles'] ) ) {
			$vars['--uacpg-card-bg']       = $settings['card_bg'] ?? '#ffffff';
			$vars['--uacpg-card-border']   = $settings['card_border'] ?? '#e5e7eb';
			$vars['--uacpg-card-radius']   = absint( $settings['card_radius'] ?? 8 ) . 'px';
			$vars['--uacpg-title-color']   = $settings['title_color'] ?? '#111827';
			$vars['--uacpg-excerpt-color'] = $settings['excerpt_color'] ?? '#4b5563';
			$vars['--uacpg-accent']        = $settings['accent_color'] ?? '#2563eb';
			$vars['--uacpg-accent-hover']  = $settings['accent_hover'] ?? '#1d4ed8';
			$vars['--uacpg-btn-text']      = $settings['btn_text_color'] ?? '#ffffff';
		}

		if ( ! empty( $settings['title_clamp'] ) ) {
			$vars['--uacpg-title-clamp'] = absint( $settings['title_clamp'] );
		}

		$parts = array();
		foreach ( $vars as $key => $val ) {
			$parts[] = $key . ':' . $val;
		}
		return implode( ';', $parts ) . ';';
	}
}
