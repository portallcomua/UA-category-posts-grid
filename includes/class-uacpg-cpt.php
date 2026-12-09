<?php
/**
 * Registers the uacpg_grid Custom Post Type and handles preset settings schema/sanitization.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_CPT {

	const POST_TYPE = 'uacpg_grid';
	const META_KEY  = '_uacpg_settings';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
	}

	public static function register_post_type() {
		$labels = array(
			'name'               => __( 'Сітки записів', 'ua-category-posts-grid' ),
			'singular_name'      => __( 'Варіант виводу', 'ua-category-posts-grid' ),
			'menu_name'          => __( 'Сітки записів', 'ua-category-posts-grid' ),
			'all_items'          => __( 'Всі варіанти виводу', 'ua-category-posts-grid' ),
			'add_new'            => __( 'Додати варіант', 'ua-category-posts-grid' ),
			'add_new_item'       => __( 'Новий варіант виводу', 'ua-category-posts-grid' ),
			'edit_item'          => __( 'Редагувати варіант виводу', 'ua-category-posts-grid' ),
			'new_item'           => __( 'Новий варіант', 'ua-category-posts-grid' ),
			'view_item'          => __( 'Переглянути', 'ua-category-posts-grid' ),
			'search_items'       => __( 'Шукати варіанти', 'ua-category-posts-grid' ),
			'not_found'          => __( 'Варіантів виводу не знайдено.', 'ua-category-posts-grid' ),
			'not_found_in_trash' => __( 'У кошику варіантів не знайдено.', 'ua-category-posts-grid' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'query_var'           => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-grid-view',
			'supports'            => array( 'title' ),
			'show_in_rest'        => false,
		);

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Default settings for every grid preset.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			// Query settings.
			'post_type'             => 'post',
			'categories'            => array(),
			'include_children'      => 1,
			'tax_relation'          => 'IN',
			'exclude_categories'    => array(),
			'exclude_posts'         => '',
			'count_mode'            => 'grid', // 'grid' | 'exact'
			'cols_desktop'          => 3,
			'cols_tablet'           => 2,
			'cols_mobile'           => 1,
			'rows'                  => 2,
			'posts_count'           => 6,
			'offset'                => 0,
			'orderby'               => 'date',
			'order'                 => 'DESC',
			'ignore_sticky'         => 1,
			'exclude_current'       => 1,
			'empty_behavior'        => 'message', // 'message' | 'hide'
			'empty_text'            => __( 'Записів у вибраних категоріях не знайдено.', 'ua-category-posts-grid' ),

			// Layout settings.
			'gap'                   => 24,
			'card_layout'           => 'vertical', // 'vertical' | 'horizontal' | 'overlay'
			'section_title_show'    => 0,
			'section_title'         => '',
			'section_title_tag'     => 'h2',

			// Card content: Image.
			'show_thumb'            => 1,
			'thumb_size'            => 'medium_large',
			'thumb_ratio'           => '16/9', // '16/9' | '4/3' | '3/2' | '1/1' | 'auto' | 'fixed'
			'thumb_height'          => 200,
			'thumb_fit'             => 'cover',
			'thumb_fallback'        => 'hide', // 'hide' | 'placeholder'
			'thumb_placeholder_url' => '',
			'thumb_link'            => 1,

			// Card content: Title.
			'show_title'            => 1,
			'title_tag'             => 'h3',
			'title_clamp'           => 0,
			'title_link'            => 1,

			// Card content: Excerpt.
			'show_excerpt'          => 1,
			'excerpt_source'        => 'auto', // 'auto' | 'content'
			'excerpt_unit'          => 'chars', // 'chars' | 'words'
			'excerpt_length'        => 140,
			'excerpt_whole_word'    => 1,
			'excerpt_suffix'        => '...',

			// Card content: Meta.
			'show_category_badge'   => 0,
			'category_badge_mode'   => 'first', // 'first' | 'all'
			'category_badge_pos'    => 'above_title', // 'above_title' | 'over_thumb'
			'show_date'             => 0,
			'show_author'           => 0,

			// Card content: Read more button.
			'show_read_more'        => 1,
			'read_more_text'        => __( 'Читати далі', 'ua-category-posts-grid' ),
			'read_more_target'      => '_self', // '_self' | '_blank'
			'read_more_style'       => 'filled', // 'filled' | 'outline' | 'link'
			'card_clickable'        => 0,

			// Global "View All" / Load more button.
			'show_view_all'         => 0,
			'view_all_position'     => 'bottom', // 'bottom' | 'header'
			'view_all_align'        => 'center', // 'left' | 'center' | 'right' | 'full'
			'view_all_text'         => __( 'Дивитись всі', 'ua-category-posts-grid' ),
			'view_all_action'       => 'self', // 'self' | 'blank' | 'ajax'
			'view_all_url_mode'     => 'auto', // 'auto' | 'custom'
			'view_all_custom_url'   => '',
			'ajax_load_mode'        => 'batch', // 'batch' | 'all'
			'ajax_step'             => 6,
			'ajax_loading_text'     => __( 'Завантаження...', 'ua-category-posts-grid' ),
			'ajax_end_behavior'     => 'hide', // 'hide' | 'message'
			'ajax_end_text'         => __( 'Всі записи завантажено', 'ua-category-posts-grid' ),
			'ajax_allow_collapse'   => 0,
			'ajax_collapse_text'    => __( 'Згорнути', 'ua-category-posts-grid' ),

			// Styling.
			'use_theme_styles'      => 0,
			'card_bg'               => '#ffffff',
			'card_border'           => '#e5e7eb',
			'card_radius'           => 8,
			'card_shadow'           => 'soft', // 'none' | 'soft' | 'medium'
			'title_color'           => '#111827',
			'excerpt_color'         => '#4b5563',
			'accent_color'          => '#2563eb',
			'accent_hover'          => '#1d4ed8',
			'btn_text_color'        => '#ffffff',
			'custom_class'          => '',
		);
	}

	/**
	 * Retrieve merged preset settings for a grid ID.
	 *
	 * @param int $grid_id Grid post ID.
	 * @return array
	 */
	public static function get_settings( $grid_id ) {
		$defaults = self::get_defaults();
		$saved    = get_post_meta( absint( $grid_id ), self::META_KEY, true );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Sanitize incoming settings array before saving.
	 *
	 * @param array $raw Raw input array.
	 * @return array
	 */
	public static function sanitize_settings( $raw ) {
		$defaults = self::get_defaults();
		$raw      = is_array( $raw ) ? $raw : array();
		$clean    = array();

		// Post type (Pro enables custom post types; fallback to post).
		$allowed_post_type = sanitize_key( $raw['post_type'] ?? 'post' );
		if ( ! post_type_exists( $allowed_post_type ) || ( 'post' !== $allowed_post_type && ! uacpg_is_pro() ) ) {
			$allowed_post_type = 'post';
		}
		$clean['post_type'] = $allowed_post_type;

		$clean['categories']         = ! empty( $raw['categories'] ) && is_array( $raw['categories'] ) ? array_values( array_filter( array_map( 'absint', $raw['categories'] ) ) ) : array();
		$clean['exclude_categories'] = ! empty( $raw['exclude_categories'] ) && is_array( $raw['exclude_categories'] ) ? array_values( array_filter( array_map( 'absint', $raw['exclude_categories'] ) ) ) : array();
		$clean['include_children']   = ! empty( $raw['include_children'] ) ? 1 : 0;
		$clean['tax_relation']       = in_array( $raw['tax_relation'] ?? 'IN', array( 'IN', 'AND' ), true ) ? $raw['tax_relation'] : 'IN';
		$clean['exclude_posts']      = sanitize_text_field( $raw['exclude_posts'] ?? '' );

		$clean['count_mode']   = in_array( $raw['count_mode'] ?? 'grid', array( 'grid', 'exact' ), true ) ? $raw['count_mode'] : 'grid';
		$clean['cols_desktop'] = max( 1, min( 6, absint( $raw['cols_desktop'] ?? $defaults['cols_desktop'] ) ) );
		$clean['cols_tablet']  = max( 1, min( 4, absint( $raw['cols_tablet'] ?? $defaults['cols_tablet'] ) ) );
		$clean['cols_mobile']  = max( 1, min( 2, absint( $raw['cols_mobile'] ?? $defaults['cols_mobile'] ) ) );
		$clean['rows']         = max( 1, min( 20, absint( $raw['rows'] ?? $defaults['rows'] ) ) );
		$clean['posts_count']  = max( 1, min( 100, absint( $raw['posts_count'] ?? $defaults['posts_count'] ) ) );
		$clean['offset']       = max( 0, absint( $raw['offset'] ?? 0 ) );

		$allowed_orderby = array( 'date', 'modified', 'title', 'comment_count', 'rand', 'menu_order', 'ID' );
		$clean['orderby'] = in_array( $raw['orderby'] ?? 'date', $allowed_orderby, true ) ? $raw['orderby'] : 'date';
		$clean['order']   = in_array( $raw['order'] ?? 'DESC', array( 'DESC', 'ASC' ), true ) ? $raw['order'] : 'DESC';

		$clean['ignore_sticky']   = ! empty( $raw['ignore_sticky'] ) ? 1 : 0;
		$clean['exclude_current'] = ! empty( $raw['exclude_current'] ) ? 1 : 0;
		$clean['empty_behavior']  = in_array( $raw['empty_behavior'] ?? 'message', array( 'message', 'hide' ), true ) ? $raw['empty_behavior'] : 'message';
		$clean['empty_text']      = sanitize_text_field( $raw['empty_text'] ?? $defaults['empty_text'] );

		// Layout.
		$clean['gap']                = min( 80, absint( $raw['gap'] ?? $defaults['gap'] ) );
		$clean['card_layout']        = in_array( $raw['card_layout'] ?? 'vertical', array( 'vertical', 'horizontal', 'overlay' ), true ) ? $raw['card_layout'] : 'vertical';
		$clean['section_title_show'] = ! empty( $raw['section_title_show'] ) ? 1 : 0;
		$clean['section_title']      = sanitize_text_field( $raw['section_title'] ?? '' );
		$clean['section_title_tag']  = in_array( $raw['section_title_tag'] ?? 'h2', array( 'h2', 'h3', 'h4', 'div', 'p' ), true ) ? $raw['section_title_tag'] : 'h2';

		// Thumb.
		$clean['show_thumb']            = ! empty( $raw['show_thumb'] ) ? 1 : 0;
		$clean['thumb_size']            = sanitize_key( $raw['thumb_size'] ?? $defaults['thumb_size'] );
		$clean['thumb_ratio']           = in_array( $raw['thumb_ratio'] ?? '16/9', array( '16/9', '4/3', '3/2', '1/1', 'auto', 'fixed' ), true ) ? $raw['thumb_ratio'] : '16/9';
		$clean['thumb_height']          = max( 60, min( 800, absint( $raw['thumb_height'] ?? $defaults['thumb_height'] ) ) );
		$clean['thumb_fit']             = in_array( $raw['thumb_fit'] ?? 'cover', array( 'cover', 'contain' ), true ) ? $raw['thumb_fit'] : 'cover';
		$clean['thumb_fallback']        = in_array( $raw['thumb_fallback'] ?? 'hide', array( 'hide', 'placeholder' ), true ) ? $raw['thumb_fallback'] : 'hide';
		$clean['thumb_placeholder_url'] = esc_url_raw( $raw['thumb_placeholder_url'] ?? '' );
		$clean['thumb_link']            = ! empty( $raw['thumb_link'] ) ? 1 : 0;

		// Title.
		$clean['show_title']  = ! empty( $raw['show_title'] ) ? 1 : 0;
		$clean['title_tag']   = in_array( $raw['title_tag'] ?? 'h3', array( 'h2', 'h3', 'h4', 'div', 'p' ), true ) ? $raw['title_tag'] : 'h3';
		$clean['title_clamp'] = min( 5, absint( $raw['title_clamp'] ?? 0 ) );
		$clean['title_link']  = ! empty( $raw['title_link'] ) ? 1 : 0;

		// Excerpt.
		$clean['show_excerpt']       = ! empty( $raw['show_excerpt'] ) ? 1 : 0;
		$clean['excerpt_source']     = in_array( $raw['excerpt_source'] ?? 'auto', array( 'auto', 'content' ), true ) ? $raw['excerpt_source'] : 'auto';
		$clean['excerpt_unit']       = in_array( $raw['excerpt_unit'] ?? 'chars', array( 'chars', 'words' ), true ) ? $raw['excerpt_unit'] : 'chars';
		$clean['excerpt_length']     = min( 2000, absint( $raw['excerpt_length'] ?? $defaults['excerpt_length'] ) );
		$clean['excerpt_whole_word'] = ! empty( $raw['excerpt_whole_word'] ) ? 1 : 0;
		$clean['excerpt_suffix']     = sanitize_text_field( $raw['excerpt_suffix'] ?? $defaults['excerpt_suffix'] );

		// Meta.
		$clean['show_category_badge'] = ! empty( $raw['show_category_badge'] ) ? 1 : 0;
		$clean['category_badge_mode'] = in_array( $raw['category_badge_mode'] ?? 'first', array( 'first', 'all' ), true ) ? $raw['category_badge_mode'] : 'first';
		$clean['category_badge_pos']  = in_array( $raw['category_badge_pos'] ?? 'above_title', array( 'above_title', 'over_thumb' ), true ) ? $raw['category_badge_pos'] : 'above_title';
		$clean['show_date']           = ! empty( $raw['show_date'] ) ? 1 : 0;
		$clean['show_author']         = ! empty( $raw['show_author'] ) ? 1 : 0;

		// Read more button.
		$clean['show_read_more']   = ! empty( $raw['show_read_more'] ) ? 1 : 0;
		$clean['read_more_text']   = sanitize_text_field( $raw['read_more_text'] ?? $defaults['read_more_text'] );
		$clean['read_more_target'] = in_array( $raw['read_more_target'] ?? '_self', array( '_self', '_blank' ), true ) ? $raw['read_more_target'] : '_self';
		$clean['read_more_style']  = in_array( $raw['read_more_style'] ?? 'filled', array( 'filled', 'outline', 'link' ), true ) ? $raw['read_more_style'] : 'filled';
		$clean['card_clickable']   = ! empty( $raw['card_clickable'] ) ? 1 : 0;

		// View All button.
		$clean['show_view_all']       = ! empty( $raw['show_view_all'] ) ? 1 : 0;
		$clean['view_all_position']   = in_array( $raw['view_all_position'] ?? 'bottom', array( 'bottom', 'header' ), true ) ? $raw['view_all_position'] : 'bottom';
		$clean['view_all_align']      = in_array( $raw['view_all_align'] ?? 'center', array( 'left', 'center', 'right', 'full' ), true ) ? $raw['view_all_align'] : 'center';
		$clean['view_all_text']       = sanitize_text_field( $raw['view_all_text'] ?? $defaults['view_all_text'] );
		$clean['view_all_action']     = in_array( $raw['view_all_action'] ?? 'self', array( 'self', 'blank', 'ajax', 'pagination' ), true ) ? $raw['view_all_action'] : 'self';
		$clean['view_all_url_mode']   = in_array( $raw['view_all_url_mode'] ?? 'auto', array( 'auto', 'custom' ), true ) ? $raw['view_all_url_mode'] : 'auto';
		$clean['view_all_custom_url'] = esc_url_raw( $raw['view_all_custom_url'] ?? '' );
		$clean['ajax_load_mode']      = in_array( $raw['ajax_load_mode'] ?? 'batch', array( 'batch', 'all' ), true ) ? $raw['ajax_load_mode'] : 'batch';
		$clean['ajax_step']           = $clean['posts_count']; // Backward-compatible legacy field; batch size follows the shared count setting.
		$clean['ajax_loading_text']   = sanitize_text_field( $raw['ajax_loading_text'] ?? $defaults['ajax_loading_text'] );
		$clean['ajax_end_behavior']   = in_array( $raw['ajax_end_behavior'] ?? 'hide', array( 'hide', 'message' ), true ) ? $raw['ajax_end_behavior'] : 'hide';
		$clean['ajax_end_text']       = sanitize_text_field( $raw['ajax_end_text'] ?? $defaults['ajax_end_text'] );
		$clean['ajax_allow_collapse'] = ! empty( $raw['ajax_allow_collapse'] ) ? 1 : 0;
		$clean['ajax_collapse_text']  = sanitize_text_field( $raw['ajax_collapse_text'] ?? $defaults['ajax_collapse_text'] );

		// Styling.
		$clean['use_theme_styles'] = ! empty( $raw['use_theme_styles'] ) ? 1 : 0;
		$clean['card_bg']          = sanitize_hex_color( $raw['card_bg'] ?? $defaults['card_bg'] ) ?: $defaults['card_bg'];
		$clean['card_border']      = sanitize_hex_color( $raw['card_border'] ?? $defaults['card_border'] ) ?: $defaults['card_border'];
		$clean['card_radius']      = min( 40, absint( $raw['card_radius'] ?? $defaults['card_radius'] ) );
		$clean['card_shadow']      = in_array( $raw['card_shadow'] ?? 'soft', array( 'none', 'soft', 'medium' ), true ) ? $raw['card_shadow'] : 'soft';
		$clean['title_color']      = sanitize_hex_color( $raw['title_color'] ?? $defaults['title_color'] ) ?: $defaults['title_color'];
		$clean['excerpt_color']    = sanitize_hex_color( $raw['excerpt_color'] ?? $defaults['excerpt_color'] ) ?: $defaults['excerpt_color'];
		$clean['accent_color']     = sanitize_hex_color( $raw['accent_color'] ?? $defaults['accent_color'] ) ?: $defaults['accent_color'];
		$clean['accent_hover']     = sanitize_hex_color( $raw['accent_hover'] ?? $defaults['accent_hover'] ) ?: $defaults['accent_hover'];
		$clean['btn_text_color']   = sanitize_hex_color( $raw['btn_text_color'] ?? $defaults['btn_text_color'] ) ?: $defaults['btn_text_color'];

		$raw_classes = preg_split( '/\s+/', trim( (string) ( $raw['custom_class'] ?? '' ) ) );
		$clean['custom_class'] = implode( ' ', array_filter( array_map( 'sanitize_html_class', $raw_classes ) ) );

		return $clean;
	}

	/**
	 * Resolve effective initial number of posts to display.
	 *
	 * @param array $settings Preset settings.
	 * @return int
	 */
	public static function get_initial_posts_count( $settings ) {
		if ( 'exact' === ( $settings['count_mode'] ?? 'grid' ) ) {
			return max( 1, absint( $settings['posts_count'] ?? 6 ) );
		}
		$cols = max( 1, absint( $settings['cols_desktop'] ?? 3 ) );
		$rows = max( 1, absint( $settings['rows'] ?? 2 ) );
		return $cols * $rows;
	}
}
