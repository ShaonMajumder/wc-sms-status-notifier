<?php
namespace WCSMS\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {
	private static $instance;
	private $option_key = 'wcsms_settings';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function get_settings() {
		$stored = get_option( $this->option_key, array() );
		return wp_parse_args( $stored, $this->defaults() );
	}

	private function defaults() {
		return array(
			'enabled'           => 0,
			'infobip_base_url'  => 'https://{your-subdomain}.api.infobip.com',
			'infobip_api_key'   => '',
			'sender_id'         => '',
			'status_toggles'    => array(
				'processing' => 1,
				'shipped'    => 0,
				'completed'  => 1,
				'cancelled'  => 0,
			),
			'templates'         => array(
				'processing' => 'Hi {name}, your order #{order_id} is now processing. Total: {total}.',
				'shipped'    => 'Hi {name}, your order #{order_id} has shipped via {courier}. Track: {tracking_url}.',
				'completed'  => 'Hi {name}, your order #{order_id} is completed. Thank you!',
				'cancelled'  => 'Hi {name}, your order #{order_id} was cancelled. Contact us if this is unexpected.',
			),
			'retry_count'       => 1,
			'timeout'           => 15,
			'enable_logging'    => 0,
			'log_retention_days'=> 14,
		);
	}

	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'SMS Notifier', 'wc-sms-status-notifier' ),
			__( 'SMS Notifier', 'wc-sms-status-notifier' ),
			'manage_woocommerce',
			'wcsms-sms-notifier',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting(
			'wcsms_settings_group',
			$this->option_key,
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'wcsms_section_general',
			__( 'General Settings', 'wc-sms-status-notifier' ),
			'__return_false',
			'wcsms_settings'
		);

		add_settings_field(
			'wcsms_enabled',
			__( 'Enable SMS', 'wc-sms-status-notifier' ),
			array( $this, 'render_checkbox' ),
			'wcsms_settings',
			'wcsms_section_general',
			array( 'label_for' => 'wcsms_enabled', 'key' => 'enabled' )
		);

		add_settings_field(
			'wcsms_infobip_base_url',
			__( 'Infobip Base URL', 'wc-sms-status-notifier' ),
			array( $this, 'render_text' ),
			'wcsms_settings',
			'wcsms_section_general',
			array( 'label_for' => 'wcsms_infobip_base_url', 'key' => 'infobip_base_url' )
		);

		add_settings_field(
			'wcsms_infobip_api_key',
			__( 'Infobip API Key', 'wc-sms-status-notifier' ),
			array( $this, 'render_password' ),
			'wcsms_settings',
			'wcsms_section_general',
			array( 'label_for' => 'wcsms_infobip_api_key', 'key' => 'infobip_api_key' )
		);

		add_settings_field(
			'wcsms_sender_id',
			__( 'Sender ID', 'wc-sms-status-notifier' ),
			array( $this, 'render_text' ),
			'wcsms_settings',
			'wcsms_section_general',
			array( 'label_for' => 'wcsms_sender_id', 'key' => 'sender_id' )
		);

		add_settings_section(
			'wcsms_section_status',
			__( 'Status Toggles', 'wc-sms-status-notifier' ),
			'__return_false',
			'wcsms_settings'
		);

		add_settings_field(
			'wcsms_status_processing',
			__( 'Processing', 'wc-sms-status-notifier' ),
			array( $this, 'render_status_checkbox' ),
			'wcsms_settings',
			'wcsms_section_status',
			array( 'label_for' => 'wcsms_status_processing', 'status' => 'processing' )
		);

		add_settings_field(
			'wcsms_status_shipped',
			__( 'Shipped', 'wc-sms-status-notifier' ),
			array( $this, 'render_status_checkbox' ),
			'wcsms_settings',
			'wcsms_section_status',
			array( 'label_for' => 'wcsms_status_shipped', 'status' => 'shipped' )
		);

		add_settings_field(
			'wcsms_status_completed',
			__( 'Completed', 'wc-sms-status-notifier' ),
			array( $this, 'render_status_checkbox' ),
			'wcsms_settings',
			'wcsms_section_status',
			array( 'label_for' => 'wcsms_status_completed', 'status' => 'completed' )
		);

		add_settings_field(
			'wcsms_status_cancelled',
			__( 'Cancelled', 'wc-sms-status-notifier' ),
			array( $this, 'render_status_checkbox' ),
			'wcsms_settings',
			'wcsms_section_status',
			array( 'label_for' => 'wcsms_status_cancelled', 'status' => 'cancelled' )
		);

		add_settings_section(
			'wcsms_section_templates',
			__( 'Message Templates', 'wc-sms-status-notifier' ),
			'__return_false',
			'wcsms_settings'
		);

		add_settings_field(
			'wcsms_template_processing',
			__( 'Processing Message', 'wc-sms-status-notifier' ),
			array( $this, 'render_template' ),
			'wcsms_settings',
			'wcsms_section_templates',
			array( 'label_for' => 'wcsms_template_processing', 'status' => 'processing' )
		);

		add_settings_field(
			'wcsms_template_shipped',
			__( 'Shipped Message', 'wc-sms-status-notifier' ),
			array( $this, 'render_template' ),
			'wcsms_settings',
			'wcsms_section_templates',
			array( 'label_for' => 'wcsms_template_shipped', 'status' => 'shipped' )
		);

		add_settings_field(
			'wcsms_template_completed',
			__( 'Completed Message', 'wc-sms-status-notifier' ),
			array( $this, 'render_template' ),
			'wcsms_settings',
			'wcsms_section_templates',
			array( 'label_for' => 'wcsms_template_completed', 'status' => 'completed' )
		);

		add_settings_field(
			'wcsms_template_cancelled',
			__( 'Cancelled Message', 'wc-sms-status-notifier' ),
			array( $this, 'render_template' ),
			'wcsms_settings',
			'wcsms_section_templates',
			array( 'label_for' => 'wcsms_template_cancelled', 'status' => 'cancelled' )
		);

		add_settings_section(
			'wcsms_section_advanced',
			__( 'Advanced', 'wc-sms-status-notifier' ),
			'__return_false',
			'wcsms_settings'
		);

		add_settings_field(
			'wcsms_retry_count',
			__( 'Retry Count', 'wc-sms-status-notifier' ),
			array( $this, 'render_retry_select' ),
			'wcsms_settings',
			'wcsms_section_advanced',
			array( 'label_for' => 'wcsms_retry_count', 'key' => 'retry_count' )
		);

		add_settings_field(
			'wcsms_timeout',
			__( 'Timeout (seconds)', 'wc-sms-status-notifier' ),
			array( $this, 'render_number' ),
			'wcsms_settings',
			'wcsms_section_advanced',
			array( 'label_for' => 'wcsms_timeout', 'key' => 'timeout', 'min' => 5, 'max' => 60 )
		);

		add_settings_field(
			'wcsms_enable_logging',
			__( 'Enable Logging', 'wc-sms-status-notifier' ),
			array( $this, 'render_checkbox' ),
			'wcsms_settings',
			'wcsms_section_advanced',
			array( 'label_for' => 'wcsms_enable_logging', 'key' => 'enable_logging' )
		);

		add_settings_field(
			'wcsms_log_retention_days',
			__( 'Log Retention Days', 'wc-sms-status-notifier' ),
			array( $this, 'render_retention_select' ),
			'wcsms_settings',
			'wcsms_section_advanced',
			array( 'label_for' => 'wcsms_log_retention_days', 'key' => 'log_retention_days' )
		);
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'WC SMS Status Notifier', 'wc-sms-status-notifier' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<a class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=wcsms-sms-notifier&tab=settings' ) ); ?>">
					<?php esc_html_e( 'Settings', 'wc-sms-status-notifier' ); ?>
				</a>
				<a class="nav-tab <?php echo 'logs' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=wcsms-sms-notifier&tab=logs' ) ); ?>">
					<?php esc_html_e( 'Logs', 'wc-sms-status-notifier' ); ?>
				</a>
			</h2>

			<?php if ( 'logs' === $tab ) : ?>
				<?php $this->render_logs(); ?>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php
					settings_fields( 'wcsms_settings_group' );
					do_settings_sections( 'wcsms_settings' );
					submit_button();
					?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_logs() {
		global $wpdb;
		$table = $wpdb->prefix . 'wcsms_logs';

		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$status   = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$success  = isset( $_GET['success'] ) ? sanitize_text_field( $_GET['success'] ) : '';

		$where  = 'WHERE 1=1';
		$params = array();

		if ( $order_id ) {
			$where   .= ' AND order_id = %d';
			$params[] = $order_id;
		}
		if ( $status ) {
			$where   .= ' AND status = %s';
			$params[] = $status;
		}
		if ( '' !== $success ) {
			$where   .= ' AND success = %d';
			$params[] = (int) $success;
		}

		$sql    = "SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT 50";
		$logs   = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );

		$base_url = admin_url( 'admin.php?page=wcsms-sms-notifier&tab=logs' );
		?>
		<form method="get">
			<input type="hidden" name="page" value="wcsms-sms-notifier" />
			<input type="hidden" name="tab" value="logs" />
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Order ID', 'wc-sms-status-notifier' ); ?></th>
					<td><input type="number" name="order_id" value="<?php echo esc_attr( $order_id ); ?>" /></td>
					<th scope="row"><?php esc_html_e( 'Status', 'wc-sms-status-notifier' ); ?></th>
					<td><input type="text" name="status" value="<?php echo esc_attr( $status ); ?>" /></td>
					<th scope="row"><?php esc_html_e( 'Success', 'wc-sms-status-notifier' ); ?></th>
					<td>
						<select name="success">
							<option value="" <?php selected( '', $success ); ?>><?php esc_html_e( 'All', 'wc-sms-status-notifier' ); ?></option>
							<option value="1" <?php selected( '1', $success ); ?>><?php esc_html_e( 'Success', 'wc-sms-status-notifier' ); ?></option>
							<option value="0" <?php selected( '0', $success ); ?>><?php esc_html_e( 'Failed', 'wc-sms-status-notifier' ); ?></option>
						</select>
					</td>
					<td><?php submit_button( __( 'Filter', 'wc-sms-status-notifier' ), 'secondary', '', false ); ?></td>
				</tr>
			</table>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Order', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Status', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Message', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Attempts', 'wc-sms-status-notifier' ); ?></th>
					<th><?php esc_html_e( 'Result', 'wc-sms-status-notifier' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="7"><?php esc_html_e( 'No logs found.', 'wc-sms-status-notifier' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( $log['created_at'] ); ?></td>
							<td><?php echo esc_html( $log['order_id'] ); ?></td>
							<td><?php echo esc_html( $log['status'] ); ?></td>
							<td><?php echo esc_html( $log['phone'] ); ?></td>
							<td><?php echo esc_html( $log['message'] ); ?></td>
							<td><?php echo esc_html( $log['attempts'] ); ?></td>
							<td>
								<?php if ( (int) $log['success'] === 1 ) : ?>
									<?php esc_html_e( 'Success', 'wc-sms-status-notifier' ); ?>
								<?php else : ?>
									<?php echo esc_html( $log['error_code'] ? $log['error_code'] : __( 'Failed', 'wc-sms-status-notifier' ) ); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<p><a href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Reset filters', 'wc-sms-status-notifier' ); ?></a></p>
		<?php
	}

	public function render_checkbox( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = ! empty( $settings[ $key ] );
		?>
		<label>
			<input type="checkbox" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?> />
		</label>
		<?php
	}

	public function render_text( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		?>
		<input type="text" class="regular-text" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" />
		<?php
	}

	public function render_password( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		?>
		<input type="password" class="regular-text" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" autocomplete="new-password" />
		<?php
	}

	public function render_number( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = isset( $settings[ $key ] ) ? (int) $settings[ $key ] : 0;
		$min      = isset( $args['min'] ) ? (int) $args['min'] : 0;
		$max      = isset( $args['max'] ) ? (int) $args['max'] : 60;
		?>
		<input type="number" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" />
		<?php
	}

	public function render_status_checkbox( $args ) {
		$settings = $this->get_settings();
		$status   = $args['status'];
		$value    = ! empty( $settings['status_toggles'][ $status ] );
		?>
		<label>
			<input type="checkbox" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[status_toggles][<?php echo esc_attr( $status ); ?>]" value="1" <?php checked( $value ); ?> />
		</label>
		<?php
	}

	public function render_template( $args ) {
		$settings = $this->get_settings();
		$status   = $args['status'];
		$value    = isset( $settings['templates'][ $status ] ) ? $settings['templates'][ $status ] : '';
		?>
		<textarea class="large-text" rows="3" id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[templates][<?php echo esc_attr( $status ); ?>]"><?php echo esc_textarea( $value ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Available variables: {order_id}, {total}, {name}, {phone}, {status}, {tracking_url}, {courier}', 'wc-sms-status-notifier' ); ?></p>
		<?php
	}

	public function render_retry_select( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = isset( $settings[ $key ] ) ? (int) $settings[ $key ] : 1;
		?>
		<select id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]">
			<option value="0" <?php selected( 0, $value ); ?>>0</option>
			<option value="1" <?php selected( 1, $value ); ?>>1</option>
			<option value="2" <?php selected( 2, $value ); ?>>2</option>
		</select>
		<?php
	}

	public function render_retention_select( $args ) {
		$settings = $this->get_settings();
		$key      = $args['key'];
		$value    = isset( $settings[ $key ] ) ? (int) $settings[ $key ] : 14;
		?>
		<select id="<?php echo esc_attr( $args['label_for'] ); ?>" name="<?php echo esc_attr( $this->option_key ); ?>[<?php echo esc_attr( $key ); ?>]">
			<option value="7" <?php selected( 7, $value ); ?>>7</option>
			<option value="14" <?php selected( 14, $value ); ?>>14</option>
			<option value="30" <?php selected( 30, $value ); ?>>30</option>
		</select>
		<?php
	}

	public function sanitize_settings( $input ) {
		$defaults = $this->defaults();
		$output   = $defaults;

		$output['enabled']          = empty( $input['enabled'] ) ? 0 : 1;
		$output['infobip_base_url'] = isset( $input['infobip_base_url'] ) ? esc_url_raw( trim( $input['infobip_base_url'] ) ) : $defaults['infobip_base_url'];
		$output['infobip_api_key']  = isset( $input['infobip_api_key'] ) ? sanitize_text_field( $input['infobip_api_key'] ) : '';
		$output['sender_id']        = isset( $input['sender_id'] ) ? sanitize_text_field( $input['sender_id'] ) : '';

		foreach ( $defaults['status_toggles'] as $status => $value ) {
			$output['status_toggles'][ $status ] = empty( $input['status_toggles'][ $status ] ) ? 0 : 1;
		}

		foreach ( $defaults['templates'] as $status => $value ) {
			$output['templates'][ $status ] = isset( $input['templates'][ $status ] ) ? sanitize_textarea_field( $input['templates'][ $status ] ) : $value;
		}

		$retry = isset( $input['retry_count'] ) ? (int) $input['retry_count'] : $defaults['retry_count'];
		$output['retry_count'] = in_array( $retry, array( 0, 1, 2 ), true ) ? $retry : $defaults['retry_count'];

		$timeout = isset( $input['timeout'] ) ? (int) $input['timeout'] : $defaults['timeout'];
		$output['timeout'] = max( 5, min( 60, $timeout ) );

		$output['enable_logging']     = empty( $input['enable_logging'] ) ? 0 : 1;
		$retention                   = isset( $input['log_retention_days'] ) ? (int) $input['log_retention_days'] : $defaults['log_retention_days'];
		$output['log_retention_days'] = in_array( $retention, array( 7, 14, 30 ), true ) ? $retention : $defaults['log_retention_days'];

		return $output;
	}
}
