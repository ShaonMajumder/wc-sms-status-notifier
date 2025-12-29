<?php
namespace WCSMS\Provider;

use WCSMS\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Infobip {
	public function send( array $payload ) {
		$settings = Settings::instance()->get_settings();
		$base_url = rtrim( $settings['infobip_base_url'], '/' );
		$api_key  = $settings['infobip_api_key'];

		$response = wp_remote_post(
			$base_url . '/sms/2/text/single',
			array(
				'timeout' => isset( $payload['timeout'] ) ? (int) $payload['timeout'] : 15,
				'headers' => array(
					'Authorization' => 'App ' . $api_key,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'from' => $payload['from'],
						'to'   => $payload['to'],
						'text' => $payload['text'],
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			$code    = $response->get_error_code();
			$message = $response->get_error_message();
			$type    = $this->classify_wp_error( $message, $code );

			return array(
				'success'         => false,
				'provider_status' => $type,
				'error_code'      => $code ? $code : $type,
				'error_message'   => $message,
			);
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$body      = wp_remote_retrieve_body( $response );

		if ( $http_code >= 200 && $http_code < 300 ) {
			return array(
				'success'         => true,
				'provider_status' => 'accepted',
				'error_code'      => '',
				'error_message'   => '',
			);
		}

		$type = $this->classify_http_error( $http_code );

		return array(
			'success'         => false,
			'provider_status' => $type,
			'error_code'      => (string) $http_code,
			'error_message'   => $body ? wp_strip_all_tags( $body ) : 'Infobip request failed.',
		);
	}

	private function classify_http_error( $http_code ) {
		if ( 401 === $http_code || 403 === $http_code ) {
			return 'auth';
		}
		if ( 400 === $http_code ) {
			return 'bad_request';
		}
		if ( 429 === $http_code ) {
			return 'rate_limited';
		}
		if ( 408 === $http_code || 504 === $http_code ) {
			return 'timeout';
		}
		return 'unknown';
	}

	private function classify_wp_error( $message, $code ) {
		$haystack = strtolower( $message . ' ' . $code );
		if ( false !== strpos( $haystack, 'timed out' ) || false !== strpos( $haystack, 'timeout' ) ) {
			return 'timeout';
		}
		if ( false !== strpos( $haystack, '401' ) || false !== strpos( $haystack, '403' ) ) {
			return 'auth';
		}
		return 'unknown';
	}
}
