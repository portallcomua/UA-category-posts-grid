<?php
/**
 * Freemius integration WITHOUT SDK — uses direct Freemius Checkout links
 * and lightweight REST API license activation/deactivation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UACPG_License {

	const OPTION_KEY = 'uacpg_license_data';
	const API_BASE   = 'https://api.freemius.com/v1';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_handle_link_activation' ) );
	}

	/**
	 * Get Freemius Product ID from constant or global settings.
	 *
	 * @return string
	 */
	public static function get_product_id() {
		if ( defined( 'UACPG_FREEMIUS_PRODUCT_ID' ) && UACPG_FREEMIUS_PRODUCT_ID ) {
			return (string) UACPG_FREEMIUS_PRODUCT_ID;
		}
		$settings = get_option( 'uacpg_global_settings', array() );
		return sanitize_text_field( $settings['freemius_product_id'] ?? '' );
	}

	/**
	 * Get Freemius Plan ID from constant or global settings.
	 *
	 * @return string
	 */
	public static function get_plan_id() {
		if ( defined( 'UACPG_FREEMIUS_PLAN_ID' ) && UACPG_FREEMIUS_PLAN_ID ) {
			return (string) UACPG_FREEMIUS_PLAN_ID;
		}
		$settings = get_option( 'uacpg_global_settings', array() );
		return sanitize_text_field( $settings['freemius_plan_id'] ?? '' );
	}

	/**
	 * Build direct Freemius Checkout / Upgrade URL without SDK.
	 *
	 * @return string
	 */
	public static function get_checkout_url() {
		$settings   = get_option( 'uacpg_global_settings', array() );
		$custom_url = trim( (string) ( $settings['freemius_checkout'] ?? '' ) );

		if ( ! empty( $custom_url ) ) {
			return esc_url_raw( $custom_url );
		}

		$product_id = self::get_product_id();
		$plan_id    = self::get_plan_id();

		if ( $product_id && $plan_id ) {
			return sprintf(
				'https://checkout.freemius.com/plugin/%s/plan/%s/',
				rawurlencode( $product_id ),
				rawurlencode( $plan_id )
			);
		}

		if ( $product_id ) {
			return sprintf(
				'https://checkout.freemius.com/plugin/%s/',
				rawurlencode( $product_id )
			);
		}

		return 'https://freemius.com/';
	}

	/**
	 * Get stored license record.
	 *
	 * @return array
	 */
	public static function get_license_data() {
		$data = get_option( self::OPTION_KEY, array() );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Whether Pro license is currently active on this site.
	 *
	 * @return bool
	 */
	public static function is_active() {
		$data = self::get_license_data();
		return ! empty( $data['active'] ) && ! empty( $data['license_key'] );
	}

	/**
	 * Unique deterministic site UID for Freemius API.
	 *
	 * @return string
	 */
	public static function get_site_uid() {
		return md5( home_url( '/' ) . '|' . get_current_blog_id() );
	}

	/**
	 * Support 1-click Pro activation via admin link:
	 * ?post_type=uacpg_grid&page=uacpg-settings&uacpg_activate_key=XXXX&_wpnonce=...
	 */
	public static function maybe_handle_link_activation() {
		if ( 'wporg' === UACPG_EDITION ) {
			return;
		}
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( empty( $_GET['uacpg_activate_key'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
		if ( ! wp_verify_nonce( $nonce, 'uacpg_link_activate' ) ) {
			return;
		}

		$key    = sanitize_text_field( wp_unslash( $_GET['uacpg_activate_key'] ) );
		$result = self::activate_license( $key );

		$redirect_url = admin_url( 'edit.php?post_type=uacpg_grid&page=uacpg-settings&tab=license' );
		if ( is_wp_error( $result ) ) {
			$redirect_url = add_query_arg( 'uacpg_lic_error', rawurlencode( $result->get_error_message() ), $redirect_url );
		} else {
			$redirect_url = add_query_arg( 'uacpg_lic_activated', '1', $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Activate license key via Freemius REST API (no SDK).
	 *
	 * @param string $license_key License key.
	 * @return array|WP_Error
	 */
	public static function activate_license( $license_key ) {
		$license_key = trim( sanitize_text_field( $license_key ) );
		if ( empty( $license_key ) ) {
			return new WP_Error( 'empty_key', __( 'Вкажіть ліцензійний ключ.', 'ua-category-posts-grid' ) );
		}

		$product_id = self::get_product_id();
		if ( empty( $product_id ) ) {
			return new WP_Error( 'missing_product', __( 'Спочатку вкажіть Freemius Product ID у налаштуваннях.', 'ua-category-posts-grid' ) );
		}

		$endpoint = sprintf( '%s/products/%s/licenses/activate.json', self::API_BASE, rawurlencode( $product_id ) );
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'uid'         => self::get_site_uid(),
						'license_key' => $license_key,
						'url'         => home_url( '/' ),
						'title'       => get_bloginfo( 'name' ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['error'] ) ) {
			$msg = $body['error']['message'] ?? __( 'Помилка активації ліцензії Freemius.', 'ua-category-posts-grid' );
			return new WP_Error( 'freemius_error', sanitize_text_field( $msg ) );
		}

		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'http_error', __( 'Не вдалося підтвердити ключ на сервері Freemius.', 'ua-category-posts-grid' ) );
		}

		$saved = array(
			'active'       => true,
			'license_key'  => $license_key,
			'activated_at' => current_time( 'mysql' ),
			'plan_id'      => $body['plan_id'] ?? self::get_plan_id(),
			'install_id'   => $body['id'] ?? '',
			'expires'      => $body['expiration'] ?? '',
		);

		update_option( self::OPTION_KEY, $saved, false );
		return $saved;
	}

	/**
	 * Deactivate license key via Freemius REST API (no SDK).
	 *
	 * @return true|WP_Error
	 */
	public static function deactivate_license() {
		$data       = self::get_license_data();
		$product_id = self::get_product_id();

		if ( ! empty( $data['license_key'] ) && ! empty( $product_id ) ) {
			$endpoint = sprintf( '%s/products/%s/licenses/deactivate.json', self::API_BASE, rawurlencode( $product_id ) );
			wp_remote_post(
				$endpoint,
				array(
					'timeout' => 15,
					'headers' => array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'uid'         => self::get_site_uid(),
							'license_key' => $data['license_key'],
							'url'         => home_url( '/' ),
						)
					),
				)
			);
		}

		delete_option( self::OPTION_KEY );
		return true;
	}
}
