<?php
/**
 * Admin list table columns, duplicate preset action, and plugin action links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Admin {

	public static function init() {
		add_filter( 'manage_' . UACPG_CPT::POST_TYPE . '_posts_columns', array( __CLASS__, 'add_columns' ) );
		add_action( 'manage_' . UACPG_CPT::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'add_row_actions' ), 10, 2 );
		add_action( 'admin_action_uacpg_duplicate_grid', array( __CLASS__, 'handle_duplicate' ) );
		add_filter( 'plugin_action_links_' . UACPG_BASENAME, array( __CLASS__, 'plugin_action_links' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	public static function enqueue_admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$is_grid_screen     = UACPG_CPT::POST_TYPE === $screen->post_type;
		$is_settings_screen = strpos( $screen->id, 'uacpg-settings' ) !== false;

		if ( ! $is_grid_screen && ! $is_settings_screen ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'uacpg-grid', UACPG_URL . 'public/css/uacpg-grid.css', array(), UACPG_VERSION );
		wp_enqueue_style( 'uacpg-admin', UACPG_URL . 'admin/assets/admin.css', array(), UACPG_VERSION );
		wp_enqueue_script( 'uacpg-admin', UACPG_URL . 'admin/assets/admin.js', array( 'jquery' ), UACPG_VERSION, true );

		wp_localize_script(
			'uacpg-admin',
			'uacpgAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'previewNonce' => wp_create_nonce( 'uacpg_preview_nonce' ),
				'copiedText'   => __( 'Скопійовано!', 'ua-category-posts-grid' ),
				'copyText'     => __( 'Копіювати', 'ua-category-posts-grid' ),
			)
		);
	}

	public static function add_columns( $columns ) {
		$new_columns = array();
		foreach ( $columns as $key => $title ) {
			$new_columns[ $key ] = $title;
			if ( 'title' === $key ) {
				$new_columns['uacpg_shortcode']  = __( 'Шорткод', 'ua-category-posts-grid' );
				$new_columns['uacpg_categories'] = __( 'Категорії', 'ua-category-posts-grid' );
				$new_columns['uacpg_layout']     = __( 'Сітка / Кількість', 'ua-category-posts-grid' );
				$new_columns['uacpg_view_all']   = __( 'Кнопка «Дивитись всі»', 'ua-category-posts-grid' );
			}
		}
		return $new_columns;
	}

	public static function render_column( $column, $post_id ) {
		$settings = UACPG_CPT::get_settings( $post_id );

		switch ( $column ) {
			case 'uacpg_shortcode':
				$shortcode = sprintf( '[ua_posts_grid id="%d"]', $post_id );
				echo '<div class="uacpg-shortcode-inline">';
				echo '<code>' . esc_html( $shortcode ) . '</code> ';
				echo '<button type="button" class="button button-small uacpg-copy-btn" data-copy="' . esc_attr( $shortcode ) . '">' . esc_html__( 'Копіювати', 'ua-category-posts-grid' ) . '</button>';
				echo '</div>';
				break;

			case 'uacpg_categories':
				if ( empty( $settings['categories'] ) ) {
					echo '<span class="description">' . esc_html__( 'Всі категорії', 'ua-category-posts-grid' ) . '</span>';
				} else {
					$names = array();
					foreach ( $settings['categories'] as $cat_id ) {
						$term = get_term( $cat_id, 'category' );
						if ( $term && ! is_wp_error( $term ) ) {
							$names[] = $term->name;
						}
					}
					echo esc_html( implode( ', ', $names ) );
				}
				break;

			case 'uacpg_layout':
				$count = UACPG_CPT::get_initial_posts_count( $settings );
				echo esc_html(
					sprintf(
						'%d кол. (%d зап.)',
						$settings['cols_desktop'],
						$count
					)
				);
				break;

			case 'uacpg_view_all':
				if ( empty( $settings['show_view_all'] ) ) {
					echo '<span class="description">—</span>';
				} else {
					$map = array(
						'self'       => __( 'Це вікно', 'ua-category-posts-grid' ),
						'blank'      => __( 'Нове вікно', 'ua-category-posts-grid' ),
						'ajax'       => __( 'AJAX знизу', 'ua-category-posts-grid' ),
						'pagination' => __( 'Нумерована пагінація', 'ua-category-posts-grid' ),
					);
					$action = $settings['view_all_action'] ?? 'self';
					echo esc_html( ( $settings['view_all_text'] ?? 'Дивитись всі' ) . ' (' . ( $map[ $action ] ?? $action ) . ')' );
				}
				break;
		}
	}

	public static function add_row_actions( $actions, $post ) {
		if ( UACPG_CPT::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_posts' ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			admin_url( 'admin.php?action=uacpg_duplicate_grid&post=' . $post->ID ),
			'uacpg_duplicate_' . $post->ID
		);

		$actions['uacpg_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Дублювати', 'ua-category-posts-grid' ) . '</a>';
		return $actions;
	}

	public static function handle_duplicate() {
		$post_id = absint( $_GET['post'] ?? 0 );
		if ( ! $post_id || ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Недостатньо прав.', 'ua-category-posts-grid' ) );
		}

		check_admin_referer( 'uacpg_duplicate_' . $post_id );

		$source = get_post( $post_id );
		if ( ! $source || UACPG_CPT::POST_TYPE !== $source->post_type ) {
			wp_die( esc_html__( 'Варіант виводу не знайдено.', 'ua-category-posts-grid' ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_title'  => $source->post_title . ' ' . __( '(Копія)', 'ua-category-posts-grid' ),
				'post_type'   => UACPG_CPT::POST_TYPE,
				'post_status' => 'publish',
			)
		);

		if ( $new_id && ! is_wp_error( $new_id ) ) {
			$settings = get_post_meta( $post_id, UACPG_CPT::META_KEY, true );
			if ( is_array( $settings ) ) {
				update_post_meta( $new_id, UACPG_CPT::META_KEY, $settings );
			}
			wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new_id ) );
			exit;
		}

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE ) );
		exit;
	}

	public static function plugin_action_links( $links ) {
		// Always initialize the checkout URL before any conditional logic.
		$checkout_url = '';

		if ( class_exists( 'UACPG_PayBox' ) && is_callable( array( 'UACPG_PayBox', 'freemius_url' ) ) ) {
			$checkout_url = (string) UACPG_PayBox::freemius_url();
		}

		$custom = array(
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE ) ) . '">' . esc_html__( 'Сітки', 'ua-category-posts-grid' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . UACPG_CPT::POST_TYPE . '&page=uacpg-settings' ) ) . '">' . esc_html__( 'Налаштування', 'ua-category-posts-grid' ) . '</a>',
		);

		if ( ! uacpg_is_pro() && '' !== $checkout_url ) {
			$custom[] = '<a href="' . esc_url( $checkout_url ) . '" target="_blank" rel="noopener noreferrer" style="color:#059669;font-weight:600;">' . esc_html__( 'Придбати PRO', 'ua-category-posts-grid' ) . '</a>';
		}

		$custom[] = '<a href="' . esc_url( 'https://uaserver.pp.ua/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Усі проєкти', 'ua-category-posts-grid' ) . '</a>';
		return array_merge( $custom, $links );
	}
}
