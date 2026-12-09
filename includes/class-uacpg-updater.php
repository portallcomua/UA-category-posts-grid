<?php
/**
 * Native GitHub Releases updater for the PRO edition.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UACPG_Updater {
	private $api_url;

	public static function init() {
		new self();
	}

	public function __construct() {
		$this->api_url = 'https://api.github.com/repos/' . UACPG_GITHUB_REPO . '/releases/latest';
		add_filter( 'update_plugins_github.com', array( $this, 'github_update' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check' ) );
		add_filter( 'plugins_api', array( $this, 'info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'normalize_folder' ), 10, 4 );
	}

	private function release() {
		$cached = get_site_transient( 'uacpg_github_release' );
		if ( false !== $cached ) { return is_array( $cached ) ? $cached : false; }
		$response = wp_remote_get( $this->api_url, array(
			'timeout' => 10,
			'headers' => array(
				'Accept' => 'application/vnd.github+json',
				'User-Agent' => 'UA-Category-Posts-Grid/' . UACPG_VERSION . '; ' . home_url( '/' ),
			),
		) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_site_transient( 'uacpg_github_release', 'error', 5 * MINUTE_IN_SECONDS );
			return false;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) { return false; }
		set_site_transient( 'uacpg_github_release', $data, 6 * HOUR_IN_SECONDS );
		return $data;
	}

	private function package_url( $release ) {
		if ( ! empty( $release['assets'] ) && is_array( $release['assets'] ) ) {
			foreach ( $release['assets'] as $asset ) {
				if ( ! empty( $asset['browser_download_url'] ) && preg_match( '/^ua-category-posts-grid-[0-9.]+\.zip$/i', $asset['name'] ?? '' ) ) {
					return esc_url_raw( $asset['browser_download_url'] );
				}
			}
		}
		return ! empty( $release['zipball_url'] ) ? esc_url_raw( $release['zipball_url'] ) : '';
	}

	public function github_update( $update, $plugin_data, $plugin_file, $locales = array() ) {
		if ( UACPG_BASENAME !== $plugin_file ) { return $update; }
		$uri  = isset( $plugin_data['UpdateURI'] ) ? (string) $plugin_data['UpdateURI'] : '';
		$host = strtolower( (string) wp_parse_url( $uri, PHP_URL_HOST ) );
		$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
		if ( 'github.com' !== $host || strtolower( UACPG_GITHUB_REPO ) !== strtolower( $path ) ) { return $update; }
		$release = $this->release();
		if ( ! is_array( $release ) || empty( $release['tag_name'] ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) ) { return $update; }
		$version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
		$package = $this->package_url( $release );
		if ( ! preg_match( '/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version ) || ! $package ) { return $update; }
		if ( ! version_compare( $version, UACPG_VERSION, '>' ) ) { return false; }
		return (object) array(
			'id' => 'https://github.com/' . UACPG_GITHUB_REPO,
			'slug' => 'ua-category-posts-grid',
			'plugin' => UACPG_BASENAME,
			'version' => $version,
			'new_version' => $version,
			'url' => $release['html_url'] ?? 'https://github.com/' . UACPG_GITHUB_REPO . '/releases/latest',
			'package' => $package,
			'requires' => '6.0',
			'requires_php' => '7.4',
		);
	}

	public function check( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) || ! is_array( $transient->checked ) || ! isset( $transient->checked[ UACPG_BASENAME ] ) ) { return $transient; }
		$release = $this->release();
		if ( ! $release ) { return $transient; }
		$version = ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' );
		$package = $this->package_url( $release );
		if ( ! $package ) { return $transient; }
		$item = (object) array(
			'slug' => 'ua-category-posts-grid',
			'plugin' => UACPG_BASENAME,
			'new_version' => $version,
			'url' => $release['html_url'] ?? 'https://github.com/' . UACPG_GITHUB_REPO,
			'package' => $package,
			'requires' => '6.0',
			'requires_php' => '7.4',
		);
		if ( version_compare( $version, UACPG_VERSION, '>' ) ) {
			$transient->response[ UACPG_BASENAME ] = $item;
		} else {
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) { $transient->no_update = array(); }
			$transient->no_update[ UACPG_BASENAME ] = $item;
		}
		return $transient;
	}

	public function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ua-category-posts-grid' !== $args->slug ) { return $result; }
		$release = $this->release();
		if ( ! $release ) { return $result; }
		return (object) array(
			'name' => 'UA Category Posts Grid',
			'slug' => 'ua-category-posts-grid',
			'version' => ltrim( sanitize_text_field( $release['tag_name'] ), 'vV' ),
			'author' => '<a href="https://uaserver.pp.ua/">UAServer</a>',
			'homepage' => 'https://github.com/' . UACPG_GITHUB_REPO,
			'requires' => '6.0',
			'requires_php' => '7.4',
			'download_link' => $this->package_url( $release ),
			'sections' => array(
				'description' => esc_html__( 'Responsive post grids with numbered pagination, AJAX load more and centralized UAServer PRO licensing.', 'ua-category-posts-grid' ),
				'changelog' => wp_kses_post( wpautop( make_clickable( (string) ( $release['body'] ?? '' ) ) ) ),
			),
		);
	}

	public function normalize_folder( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( empty( $hook_extra['plugin'] ) || UACPG_BASENAME !== $hook_extra['plugin'] ) { return $source; }
		$expected = trailingslashit( $remote_source ) . 'ua-category-posts-grid';
		if ( untrailingslashit( $source ) === untrailingslashit( $expected ) ) { return $source; }
		global $wp_filesystem;
		if ( ! $wp_filesystem ) { return $source; }
		if ( $wp_filesystem->exists( $expected ) ) { $wp_filesystem->delete( $expected, true ); }
		return $wp_filesystem->move( $source, $expected, true ) ? trailingslashit( $expected ) : $source;
	}
}
