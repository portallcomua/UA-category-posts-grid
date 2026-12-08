<?php
/**
 * Registers [ua_posts_grid], legacy [category_posts], and Gutenberg block.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Shortcode {

	public static function init() {
		add_shortcode( 'ua_posts_grid', array( __CLASS__, 'render_new_shortcode' ) );
		add_shortcode( 'category_posts', array( __CLASS__, 'render_legacy_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * New preset shortcode: [ua_posts_grid id="123" cols="4" cat="1,2"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_new_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'slug'  => '',
				'cat'   => '',
				'cols'  => '',
				'rows'  => '',
				'count' => '',
				'chars' => '',
				'words' => '',
			),
			$atts,
			'ua_posts_grid'
		);

		$grid_id = absint( $atts['id'] );

		if ( ! $grid_id && ! empty( $atts['slug'] ) ) {
			$found = get_page_by_path( sanitize_title( $atts['slug'] ), OBJECT, UACPG_CPT::POST_TYPE );
			if ( $found ) {
				$grid_id = $found->ID;
			}
		}

		if ( ! $grid_id ) {
			return '';
		}

		$overrides = array();
		if ( '' !== $atts['cat'] ) {
			$overrides['categories'] = array_filter( array_map( 'absint', explode( ',', $atts['cat'] ) ) );
		}
		if ( '' !== $atts['cols'] ) {
			$overrides['cols_desktop'] = absint( $atts['cols'] );
		}
		if ( '' !== $atts['rows'] ) {
			$overrides['rows']       = absint( $atts['rows'] );
			$overrides['count_mode'] = 'grid';
		}
		if ( '' !== $atts['count'] ) {
			$overrides['posts_count'] = absint( $atts['count'] );
			$overrides['count_mode']  = 'exact';
		}
		if ( '' !== $atts['chars'] ) {
			$overrides['excerpt_unit']   = 'chars';
			$overrides['excerpt_length'] = absint( $atts['chars'] );
		} elseif ( '' !== $atts['words'] ) {
			$overrides['excerpt_unit']   = 'words';
			$overrides['excerpt_length'] = absint( $atts['words'] );
		}

		return UACPG_Renderer::render_grid( $grid_id, $overrides );
	}

	/**
	 * Backward-compatible legacy shortcode: [category_posts cat="1,2" cols="3" rows="2" words="20"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_legacy_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'cat'   => '',
				'cols'  => 3,
				'rows'  => 2,
				'words' => 20,
				'chars' => '',
			),
			$atts,
			'category_posts'
		);

		$overrides = array(
			'categories'   => '' !== $atts['cat'] ? array_filter( array_map( 'absint', explode( ',', $atts['cat'] ) ) ) : array(),
			'cols_desktop' => max( 1, absint( $atts['cols'] ) ),
			'rows'         => max( 1, absint( $atts['rows'] ) ),
			'count_mode'   => 'grid',
		);

		if ( '' !== $atts['chars'] ) {
			$overrides['excerpt_unit']   = 'chars';
			$overrides['excerpt_length'] = absint( $atts['chars'] );
		} else {
			$overrides['excerpt_unit']   = 'words';
			$overrides['excerpt_length'] = absint( $atts['words'] );
		}

		return UACPG_Renderer::render_grid( 0, $overrides );
	}

	/**
	 * Register lightweight Gutenberg block using existing presets.
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'uacpg-block',
			UACPG_URL . 'public/js/uacpg-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ),
			UACPG_VERSION,
			true
		);

		$grids   = get_posts(
			array(
				'post_type'      => UACPG_CPT::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$options = array(
			array(
				'label' => __( '— Оберіть варіант виводу —', 'ua-category-posts-grid' ),
				'value' => 0,
			),
		);
		foreach ( $grids as $grid ) {
			$options[] = array(
				'label' => $grid->post_title . ' (#' . $grid->ID . ')',
				'value' => $grid->ID,
			);
		}

		wp_localize_script(
			'uacpg-block',
			'uacpgBlockData',
			array(
				'grids' => $options,
			)
		);

		register_block_type(
			'uacpg/posts-grid',
			array(
				'editor_script'   => 'uacpg-block',
				'render_callback' => array( __CLASS__, 'render_block_callback' ),
				'attributes'      => array(
					'gridId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
			)
		);
	}

	public static function render_block_callback( $attributes ) {
		$grid_id = absint( $attributes['gridId'] ?? 0 );
		if ( ! $grid_id ) {
			return is_admin() ? '<p>' . esc_html__( 'Оберіть варіант сітки у налаштуваннях блока.', 'ua-category-posts-grid' ) . '</p>' : '';
		}
		return UACPG_Renderer::render_grid( $grid_id );
	}
}
