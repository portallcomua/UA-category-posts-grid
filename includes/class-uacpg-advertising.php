<?php
/**
 * Centralized UAServer admin footer ads, project banner and All Projects link.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class UACPG_Advertising {
	const PROJECT_SLUG = 'ua-category-posts-grid';
	const CENTRAL_SITE = 'https://uaserver.pp.ua';

	public static function init() {
		add_action( 'admin_footer', array( __CLASS__, 'render_footer' ), 30 );
	}

	private static function endpoint( $path ) {
		$base = apply_filters( 'uacpg_project_manager_url', self::CENTRAL_SITE );
		return trailingslashit( esc_url_raw( $base ) ) . 'wp-json/uapm/v1/' . ltrim( $path, '/' );
	}

	private static function remote_json( $path, $cache_key, $ttl ) {
		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) { return $cached; }
		$response = wp_remote_get( self::endpoint( $path ), array(
			'timeout' => 5,
			'redirection' => 2,
			'headers' => array( 'Accept' => 'application/json', 'User-Agent' => 'UA-Category-Posts-Grid/' . UACPG_VERSION ),
		) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) { return array(); }
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) { return array(); }
		if ( $ttl > 0 ) { set_transient( $cache_key, $data, $ttl ); }
		return $data;
	}

	public static function render_footer() {
		if ( ! is_admin() || is_feed() || ! function_exists( 'get_current_screen' ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || ( UACPG_CPT::POST_TYPE !== $screen->post_type && false === strpos( (string) $screen->id, 'uacpg-settings' ) ) ) { return; }

		$config = self::remote_json( 'project-config/' . self::PROJECT_SLUG, 'uacpg_pm_config', 5 * MINUTE_IN_SECONDS );
		$ad     = self::remote_json( 'ad/' . self::PROJECT_SLUG, 'uacpg_pm_ad', 5 * MINUTE_IN_SECONDS );
		$ad_html = ! empty( $ad['active'] ) && ! empty( $ad['html'] ) ? wp_kses_post( $ad['html'] ) : '';
		$banner  = ! empty( $config['project_banner_visible'] ) && ! empty( $config['project_banner_html'] ) ? wp_kses_post( $config['project_banner_html'] ) : '';
		$all_url = ! empty( $config['all_projects_visible'] ) && ! empty( $config['all_projects_url'] ) ? esc_url( $config['all_projects_url'] ) : '';
		if ( ! $ad_html && ! $banner && ! $all_url ) { return; }

		echo '<div class="uacpg-project-manager-footer" style="max-width:1100px;margin:24px auto 12px;padding:12px 16px;border:1px solid #e2e8f0;border-radius:10px;box-sizing:border-box;background:#fff">';
		if ( $ad_html ) { echo '<div class="uacpg-pm-ad">' . $ad_html . '</div>'; }
		if ( $banner ) { echo '<div class="uacpg-pm-project-banner">' . $banner . '</div>'; }
		if ( $all_url ) {
			echo '<p style="margin:8px 0 0"><a href="' . $all_url . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Усі проєкти UAServer', 'ua-category-posts-grid' ) . '</a></p>';
		}
		echo '</div>';
	}
}
