<?php
/**
 * Uninstall handler for UA Category Posts Grid.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$global_settings = get_option( 'uacpg_global_settings', array() );
$should_delete   = ! empty( $global_settings['delete_on_uninstall'] );

if ( ! $should_delete ) {
	return;
}

$grids = get_posts(
	array(
		'post_type'      => 'uacpg_grid',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);

if ( ! empty( $grids ) ) {
	foreach ( $grids as $grid_id ) {
		wp_delete_post( $grid_id, true );
	}
}

delete_option( 'uacpg_global_settings' );
delete_option( 'uacpg_license_data' );

global $wpdb;
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_uacpg_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_uacpg_' ) . '%'
	)
);
