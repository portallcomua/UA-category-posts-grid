<?php
/**
 * UA Project Manager / Pay Box bridge. Freemius credentials and all payment
 * methods remain centralized in UA Project Manager; no SDK or payment secrets
 * are stored by this plugin.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class UACPG_PayBox {
	const SERVICE_SLUG = 'ua-category-posts-grid';
	const SERVICE_NAME = 'UA Category Posts Grid';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_service' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
	}

	public static function register_service() {
		if ( class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
			\\UAPM\\PayBox\\UPB_Services::register(
				self::SERVICE_SLUG,
				self::SERVICE_NAME,
				array( 'description' => 'UA Category Posts Grid PRO — розширені макети, типи записів і можливості сіток.', 'enabled' => 1 )
			);
		} elseif ( function_exists( '\\UAPM\\PayBox\\upb_register_service' ) ) {
			\\UAPM\\PayBox\\upb_register_service( self::SERVICE_SLUG, self::SERVICE_NAME, array( 'description' => 'UA Category Posts Grid PRO', 'enabled' => 1 ) );
		}
	}

	public static function service() {
		if ( class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
			return \\UAPM\\PayBox\\UPB_Services::by_slug( self::SERVICE_SLUG );
		}
		return null;
	}

	public static function service_id() {
		$service = self::service();
		return $service ? absint( $service['id'] ?? 0 ) : 0;
	}

	public static function is_pro() {
		$id = self::service_id();
		if ( ! $id || ! class_exists( '\\UAPM\\PayBox\\UPB_Premium' ) ) {
			return false;
		}
		$state = \\UAPM\\PayBox\\UPB_Premium::state( get_current_user_id(), $id );
		return ! empty( $state['state'] ) && in_array( $state['state'], array( 'active', 'expiring', 'unlimited' ), true );
	}

	/** Return only the Freemius checkout URL. Privat Konvert is never rendered in wp-admin. */
	public static function freemius_url() {
		$service = self::service();
		if ( ! $service || ! class_exists( '\\UAPM\\PayBox\\UPB_Freemius' ) ) {
			return '';
		}
		return \\UAPM\\PayBox\\UPB_Freemius::checkout_url( $service );
	}

	public static function admin_notice() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) { return; }
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( UACPG_CPT::POST_TYPE !== $screen->post_type && false === strpos( (string) $screen->id, 'uacpg-settings' ) ) ) { return; }

		if ( ! class_exists( '\\UAPM\\PayBox\\UPB_Services' ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Для керування PRO, Freemius та оплатою підключіть UA Project Manager з модулем Pay Box.', 'ua-category-posts-grid' ) . '</p></div>';
			return;
		}
		if ( self::is_pro() ) {
			echo '<div class="notice notice-success"><p><strong>UA Category Posts Grid PRO</strong> — ' . esc_html__( 'активний для цього сайту.', 'ua-category-posts-grid' ) . '</p></div>';
			return;
		}
		$url = self::freemius_url();
		echo '<div class="notice notice-info"><p><strong>UA Category Posts Grid PRO</strong> — ' . esc_html__( 'керування ліцензією через UA Project Manager / Pay Box.', 'ua-category-posts-grid' );
		if ( $url ) {
			echo ' <a class="button button-primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Придбати PRO через Freemius', 'ua-category-posts-grid' ) . '</a>';
		}
		echo '</p></div>';
	}
}
