# WC SMS Status Notifier

WC SMS Status Notifier is a lightweight WooCommerce utility that sends SMS updates to customers when order statuses change. It is designed for shared hosting environments and relies on WordPress + WooCommerce only.

## Why this plugin

Stores need a simple way to keep customers informed without adding queues, workers, or external infrastructure. This plugin uses Infobip's HTTP API via `wp_remote_post()` and WP-Cron for retries and cleanup.

## Features

- Send SMS on order status changes: processing, shipped, completed, cancelled
- Infobip API integration (base URL + API key)
- Message templates with variables
- Retry via WP-Cron with a small backoff
- Log viewer with filters
- Shared hosting friendly (no workers)

## Requirements

- WordPress 5.8+
- WooCommerce 5.0+
- PHP 7.4+
- Infobip account and API key

## Installation

1. Upload the `wc-sms-status-notifier` folder to `wp-content/plugins/`.
2. Activate the plugin in WordPress.
3. Go to WooCommerce > SMS Notifier.

## Setup

1. **Infobip Base URL**: Use the format `https://{your-subdomain}.api.infobip.com` and replace the subdomain with your Infobip account subdomain.
2. **Infobip API Key**: Create an API key in Infobip (Account -> API Keys).
3. **Sender ID**: Use an approved sender ID from your Infobip account.
4. Enable the statuses you want to notify.
5. Customize message templates.

### Testing

- Use a real mobile number or Infobip test number (if available in your account).
- Start with one status (e.g., processing) and place a test order to confirm delivery.

## Template Variables

You can use the following variables in templates:

- `{order_id}` - Order number
- `{total}` - Formatted order total
- `{name}` - Billing name
- `{phone}` - Billing phone
- `{status}` - Status slug (processing, shipped, completed, cancelled)
- `{tracking_url}` - Value of `tracking_url` order meta (if set)
- `{courier}` - Value of `courier` order meta (if set)

Example:
`Hi {name}, your order #{order_id} is now {status}. Total: {total}.`

## Logs and Retries

- Failed sends are retried using WP-Cron (no background worker needed).
- Logs are stored in a custom DB table and visible in the plugin admin page.
- Log retention can be set to 7, 14, or 30 days.

## Troubleshooting

- **No SMS sent**: Confirm the plugin is enabled and the status toggle is on.
- **Auth errors**: Check your Infobip API key and base URL.
- **Timeouts**: Increase the timeout setting (default 15 seconds).
- **No retries**: Ensure WP-Cron runs (or configure a system cron to call `wp-cron.php`).
- **Missing tracking URL**: Ensure the order meta keys `tracking_url` and `courier` are set by your fulfillment workflow.

## Roadmap

- Additional SMS providers
- Per-country phone formatting
- Customer opt-out keyword handling

## License

GPL-2.0-or-later

## 👨‍💻 Built & Maintained By

👔 Ready to join a team building high-impact systems
📨 Let’s connect for backend, DevOps, or system design roles
**Shaon Majumder**  
Senior Software Engineer  
Open source contributor | Laravel ecosystem expert | System design advocate  
🔗 [LinkedIn](https://linkedin.com/in/shaonmajumder) • [Portfolio](http://shaonresume.netlify.app/)
