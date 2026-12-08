<?php
/**
 * Lightweight GitHub Releases auto-updater (excluded automatically in WordPress.org builds).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_Updater {

	const CACHE_KEY = 'uacpg_github_latest_release';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_update' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 10, 3 );
	}

	private static function get_latest_release() {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) {
			return $cached;
		}

		$url      = sprintf( 'https://api.github.com/repos/%s/releases/latest', UACPG_GITHUB_REPO );
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$release = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $release['tag_name'] ) ) {
			return false;
		}

		set_transient( self::CACHE_KEY, $release, 6 * HOUR_IN_SECONDS );
		return $release;
	}

	private static function find_zip_asset( $release ) {
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( isset( $asset['name'] ) && 'ua-category-posts-grid.zip' === $asset['name'] && ! empty( $asset['browser_download_url'] ) ) {
					return $asset['browser_download_url'];
				}
			}
		}
		return $release['zipball_url'] ?? '';
	}

	public static function check_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$release = self::get_latest_release();
		if ( ! $release ) {
			return $transient;
		}

		$remote_version = ltrim( $release['tag_name'], 'vV' );
		if ( version_compare( UACPG_VERSION, $remote_version, '<' ) ) {
			$zip_url = self::find_zip_asset( $release );
			if ( $zip_url ) {
				$transient->response[ UACPG_BASENAME ] = (object) array(
					'slug'        => 'ua-category-posts-grid',
					'plugin'      => UACPG_BASENAME,
					'new_version' => $remote_version,
					'url'         => $release['html_url'] ?? '',
					'package'     => $zip_url,
				);
			}
		}

		return $transient;
	}

	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-category-posts-grid' !== $args->slug ) {
			return $result;
		}

		$release = self::get_latest_release();
		if ( ! $release ) {
			return $result;
		}

		$remote_version = ltrim( $release['tag_name'], 'vV' );
		$info           = new stdClass();
		$info->name     = 'UA Category Posts Grid';
		$info->slug     = 'ua-category-posts-grid';
		$info->version  = $remote_version;
		$info->author   = '<a href="https://github.com/portallcomua">Portall Dev</a>';
		$info->homepage = 'https://github.com/' . UACPG_GITHUB_REPO;
		$info->download_link = self::find_zip_asset( $release );
		$info->sections = array(
			'description' => 'Конструктор адаптивних сіток записів з категорій із персональними шорткодами та AJAX-розгортанням.',
			'changelog'   => nl2br( esc_html( $release['body'] ?? '' ) ),
		);

		return $info;
	}
}
