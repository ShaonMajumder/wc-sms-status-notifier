<?php
namespace WCSMS;

use WCSMS\Admin\Settings;
use WCSMS\Provider\Infobip;
use WCSMS\Jobs\Retry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {
	private static $instance;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		add_action( 'woocommerce_order_status_changed', array( $this, 'handle_status_change' ), 10, 4 );

		Settings::instance()->init();
		Retry::instance()->init();
		Logger::instance()->init();
	}

	public static function activate() {
		self::create_tables();

		if ( ! wp_next_scheduled( 'wcsms_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wcsms_cleanup_logs' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'wcsms_cleanup_logs' );
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$logs_table      = $wpdb->prefix . 'wcsms_logs';
		$queue_table     = $wpdb->prefix . 'wcsms_queue';

		$sql_logs = "CREATE TABLE {$logs_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			order_id bigint(20) unsigned NOT NULL,
			status varchar(50) NOT NULL,
			phone varchar(50) NOT NULL,
			message text NOT NULL,
			provider_status varchar(50) DEFAULT '' NOT NULL,
			success tinyint(1) NOT NULL DEFAULT 0,
			attempts int(11) NOT NULL DEFAULT 0,
			error_code varchar(50) DEFAULT '' NOT NULL,
			error_message text NOT NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY status (status),
			KEY success (success),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_queue = "CREATE TABLE {$queue_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			order_id bigint(20) unsigned NOT NULL,
			status varchar(50) NOT NULL,
			phone varchar(50) NOT NULL,
			message text NOT NULL,
			attempts int(11) NOT NULL DEFAULT 0,
			last_error_code varchar(50) DEFAULT '' NOT NULL,
			last_error_message text NOT NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_logs );
		dbDelta( $sql_queue );
	}

	public function handle_status_change( $order_id, $old_status, $new_status, $order ) {
		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}

		$settings = Settings::instance()->get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}
		if ( empty( $settings['infobip_api_key'] ) || empty( $settings['sender_id'] ) || empty( $settings['infobip_base_url'] ) ) {
			return;
		}

		$status_key = sanitize_key( $new_status );
		if ( empty( $settings['status_toggles'][ $status_key ] ) ) {
			return;
		}

		$phone = $order->get_billing_phone();
		if ( empty( $phone ) ) {
			return;
		}

		$template = isset( $settings['templates'][ $status_key ] ) ? $settings['templates'][ $status_key ] : '';
		$template = trim( (string) $template );
		if ( '' === $template ) {
			return;
		}

		$message = $this->build_message( $template, $order, $status_key );

		$provider = new Infobip();
		$result   = $provider->send(
			array(
				'to'      => $this->sanitize_phone( $phone ),
				'from'    => $settings['sender_id'],
				'text'    => $message,
				'timeout' => (int) $settings['timeout'],
			)
		);

		$attempts = 1;
		Logger::instance()->log(
			array(
				'order_id'        => $order_id,
				'status'          => $status_key,
				'phone'           => $phone,
				'message'         => $message,
				'provider_status' => $result['provider_status'],
				'success'         => $result['success'],
				'attempts'        => $attempts,
				'error_code'      => $result['error_code'],
				'error_message'   => $result['error_message'],
			)
		);

		if ( ! $result['success'] ) {
			Retry::instance()->maybe_enqueue_retry(
				array(
					'order_id'      => $order_id,
					'status'        => $status_key,
					'phone'         => $phone,
					'message'       => $message,
					'attempts'      => $attempts,
					'error_code'    => $result['error_code'],
					'error_message' => $result['error_message'],
				),
				(int) $settings['retry_count']
			);
		}
	}

	private function build_message( $template, \WC_Order $order, $status_key ) {
		$tracking_url = (string) $order->get_meta( 'tracking_url' );
		$courier      = (string) $order->get_meta( 'courier' );

		$replacements = array(
			'{order_id}'     => $order->get_order_number(),
			'{total}'        => $order->get_formatted_order_total(),
			'{name}'         => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'{phone}'        => $order->get_billing_phone(),
			'{status}'       => $status_key,
			'{tracking_url}' => $tracking_url,
			'{courier}'      => $courier,
		);

		return strtr( $template, $replacements );
	}

	private function sanitize_phone( $phone ) {
		$phone = (string) $phone;
		return preg_replace( '/[^0-9+]/', '', $phone );
	}
}
