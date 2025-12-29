<?php
namespace WCSMS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Logger {
	private static $instance;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		add_action( 'wcsms_cleanup_logs', array( $this, 'cleanup_logs' ) );
	}

	public function log( array $data ) {
		$settings = Admin\Settings::instance()->get_settings();
		if ( empty( $settings['enable_logging'] ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'wcsms_logs';

		$wpdb->insert(
			$table,
			array(
				'created_at'      => current_time( 'mysql' ),
				'order_id'        => (int) $data['order_id'],
				'status'          => sanitize_key( $data['status'] ),
				'phone'           => sanitize_text_field( $data['phone'] ),
				'message'         => wp_kses_post( $data['message'] ),
				'provider_status' => sanitize_text_field( $data['provider_status'] ),
				'success'         => (int) (bool) $data['success'],
				'attempts'        => (int) $data['attempts'],
				'error_code'      => sanitize_text_field( $data['error_code'] ),
				'error_message'   => wp_kses_post( $data['error_message'] ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public function cleanup_logs() {
		$settings = Admin\Settings::instance()->get_settings();
		$days     = isset( $settings['log_retention_days'] ) ? (int) $settings['log_retention_days'] : 14;
		if ( $days <= 0 ) {
			return;
		}

		global $wpdb;
		$table   = $wpdb->prefix . 'wcsms_logs';
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * $days );
		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff )
		);
	}
}
