<?php
namespace WCSMS\Jobs;

use WCSMS\Admin\Settings;
use WCSMS\Logger;
use WCSMS\Provider\Infobip;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Retry {
	private static $instance;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		add_action( 'wcsms_retry_send', array( $this, 'process_retry' ) );
	}

	public function maybe_enqueue_retry( array $payload, $retry_count ) {
		$max_attempts = 1 + max( 0, (int) $retry_count );
		if ( (int) $payload['attempts'] >= $max_attempts ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'wcsms_queue';

		$wpdb->insert(
			$table,
			array(
				'created_at'        => current_time( 'mysql' ),
				'order_id'          => (int) $payload['order_id'],
				'status'            => sanitize_key( $payload['status'] ),
				'phone'             => sanitize_text_field( $payload['phone'] ),
				'message'           => wp_kses_post( $payload['message'] ),
				'attempts'          => (int) $payload['attempts'],
				'last_error_code'   => sanitize_text_field( $payload['error_code'] ),
				'last_error_message'=> wp_kses_post( $payload['error_message'] ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		$queue_id = (int) $wpdb->insert_id;
		if ( $queue_id ) {
			$this->schedule_retry( $queue_id, (int) $payload['attempts'] );
		}
	}

	public function process_retry( $queue_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'wcsms_queue';

		$item = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $queue_id ),
			ARRAY_A
		);
		if ( ! $item ) {
			return;
		}

		$settings     = Settings::instance()->get_settings();
		$max_attempts = 1 + max( 0, (int) $settings['retry_count'] );
		$attempts     = (int) $item['attempts'] + 1;

		$provider = new Infobip();
		$result   = $provider->send(
			array(
				'to'      => preg_replace( '/[^0-9+]/', '', $item['phone'] ),
				'from'    => $settings['sender_id'],
				'text'    => $item['message'],
				'timeout' => (int) $settings['timeout'],
			)
		);

		Logger::instance()->log(
			array(
				'order_id'        => $item['order_id'],
				'status'          => $item['status'],
				'phone'           => $item['phone'],
				'message'         => $item['message'],
				'provider_status' => $result['provider_status'],
				'success'         => $result['success'],
				'attempts'        => $attempts,
				'error_code'      => $result['error_code'],
				'error_message'   => $result['error_message'],
			)
		);

		if ( $result['success'] ) {
			$wpdb->delete( $table, array( 'id' => (int) $queue_id ), array( '%d' ) );
			return;
		}

		if ( $attempts >= $max_attempts ) {
			$wpdb->delete( $table, array( 'id' => (int) $queue_id ), array( '%d' ) );
			return;
		}

		$wpdb->update(
			$table,
			array(
				'attempts'           => $attempts,
				'last_error_code'    => sanitize_text_field( $result['error_code'] ),
				'last_error_message' => wp_kses_post( $result['error_message'] ),
			),
			array( 'id' => (int) $queue_id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);

		$this->schedule_retry( (int) $queue_id, $attempts );
	}

	private function schedule_retry( $queue_id, $attempts ) {
		$delay = max( 60, 120 * (int) $attempts );
		if ( ! wp_next_scheduled( 'wcsms_retry_send', array( (int) $queue_id ) ) ) {
			wp_schedule_single_event( time() + $delay, 'wcsms_retry_send', array( (int) $queue_id ) );
		}
	}
}
