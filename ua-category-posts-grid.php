<?php
/**
 * Plugin Name:       UA Category Posts Grid
 * Plugin URI:        https://github.com/portallcomua/UA-category-posts-grid
 * Description:       Конструктор адаптивних сіток записів з категорій із персональними шорткодами, гнучкими налаштуваннями карток, AJAX-розгортанням та інтеграцією Freemius без SDK.
 * Version:           2.1.0
 * Update URI:        https://github.com/portallcomua/UA-category-posts-grid
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Portall Dev
 * Author URI:        https://github.com/portallcomua
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ua-category-posts-grid
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UACPG_VERSION', '2.1.0' );
define( 'UACPG_FILE', __FILE__ );
define( 'UACPG_PATH', plugin_dir_path( __FILE__ ) );
define( 'UACPG_URL', plugin_dir_url( __FILE__ ) );
define( 'UACPG_BASENAME', plugin_basename( __FILE__ ) );

if ( ! defined( 'UACPG_EDITION' ) ) {
	define( 'UACPG_EDITION', 'github' ); // 'github' | 'wporg'
}

if ( ! defined( 'UACPG_GITHUB_REPO' ) ) {
	define( 'UACPG_GITHUB_REPO', 'portallcomua/UA-category-posts-grid' );
}

require_once UACPG_PATH . 'includes/class-uacpg-cpt.php';
require_once UACPG_PATH . 'includes/class-uacpg-query.php';
require_once UACPG_PATH . 'includes/class-uacpg-renderer.php';
require_once UACPG_PATH . 'includes/class-uacpg-shortcode.php';
require_once UACPG_PATH . 'includes/class-uacpg-ajax.php';
require_once UACPG_PATH . 'includes/class-uacpg-license.php';
require_once UACPG_PATH . 'includes/class-uacpg-paybox.php';
require_once UACPG_PATH . 'includes/class-uacpg-advertising.php';
require_once UACPG_PATH . 'includes/class-uacpg-language.php';

if ( 'wporg' !== UACPG_EDITION && file_exists( UACPG_PATH . 'includes/class-uacpg-updater.php' ) ) {
	require_once UACPG_PATH . 'includes/class-uacpg-updater.php';
}

if ( is_admin() ) {
	require_once UACPG_PATH . 'admin/class-uacpg-admin.php';
	require_once UACPG_PATH . 'admin/class-uacpg-metaboxes.php';
	require_once UACPG_PATH . 'admin/class-uacpg-settings-page.php';
}

/**
 * Check if Pro license is active.
 *
 * @return bool
 */
function uacpg_is_pro() {
	if ( 'wporg' === UACPG_EDITION ) {
		return (bool) apply_filters( 'uacpg_is_pro', false );
	}
	$active = class_exists( 'UACPG_PayBox' ) && UACPG_PayBox::is_pro();
	if ( ! $active && class_exists( 'UACPG_License' ) ) {
		$active = UACPG_License::is_active(); // Preserve legacy activations during migration.
	}
	return (bool) apply_filters( 'uacpg_is_pro', $active );
}

/**
 * Bootstrap plugin components.
 */
function uacpg_init_plugin() {
	load_plugin_textdomain(
		'ua-category-posts-grid',
		false,
		dirname( UACPG_BASENAME ) . '/languages'
	);

	UACPG_CPT::init();
	UACPG_Query::init();
	UACPG_Renderer::init();
	UACPG_Shortcode::init();
	UACPG_AJAX::init();
	UACPG_License::init();
	if ( 'wporg' !== UACPG_EDITION ) {
		UACPG_PayBox::init();
		UACPG_Advertising::init();
	}
	UACPG_Language::init();

	if ( 'wporg' !== UACPG_EDITION && class_exists( 'UACPG_Updater' ) ) {
		UACPG_Updater::init();
	}

	if ( is_admin() ) {
		UACPG_Admin::init();
		UACPG_Metaboxes::init();
		UACPG_Settings_Page::init();
	}
}
add_action( 'plugins_loaded', 'uacpg_init_plugin' );

/**
 * Plugin activation hook.
 */
function uacpg_activate_plugin() {
	UACPG_CPT::register_post_type();
	flush_rewrite_rules();

	if ( false === get_option( 'uacpg_global_settings' ) ) {
		add_option(
			'uacpg_global_settings',
			array(
				'default_placeholder' => '',
				'cache_ttl'           => 0,
				'delete_on_uninstall' => 0,
				'freemius_product_id' => '',
				'freemius_plan_id'    => '',
				'freemius_checkout'   => '',
			)
		);
	}
}
register_activation_hook( __FILE__, 'uacpg_activate_plugin' );

/**
 * Plugin deactivation hook.
 */
function uacpg_deactivate_plugin() {
	UACPG_Query::flush_all_cache();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'uacpg_deactivate_plugin' );
