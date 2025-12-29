<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

delete_option( 'wcsms_settings' );

$logs_table  = $wpdb->prefix . 'wcsms_logs';
$queue_table = $wpdb->prefix . 'wcsms_queue';

$wpdb->query( "DROP TABLE IF EXISTS {$logs_table}" );
$wpdb->query( "DROP TABLE IF EXISTS {$queue_table}" );

wp_clear_scheduled_hook( 'wcsms_cleanup_logs' );
wp_clear_scheduled_hook( 'wcsms_retry_send' );
