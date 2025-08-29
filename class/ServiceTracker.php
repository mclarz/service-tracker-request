<?php

class ServiceTracker
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_settings_page()
    {
        add_options_page(
            'Service Tracker',
            'Service Tracker',
            'manage_options',
            'service-tracker',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Register settings, section, and fields
     */
    public function register_settings()
    {

        register_setting(
            'service_tracker_options_group',
            'service_tracker_slack_webhook',
            [
                'sanitize_callback' => [$this, 'validate_webhook_and_save']
            ]
        );

        add_settings_section(
            'service_tracker_section',
            'Slack Webhook Settings',
            null,
            'service-tracker'
        );

        add_settings_field(
            'service_tracker_slack_webhook',
            'Slack Webhook URL',
            [$this, 'webhook_field_callback'],
            'service-tracker',
            'service_tracker_section'
        );
    }

    /**
     * render the webhook URL input field
     */
    public function webhook_field_callback()
    {
        $value = esc_url(get_option('service_tracker_slack_webhook', ''));
?>
        <input type="text" id="service_tracker_slack_webhook"
            name="service_tracker_slack_webhook"
            value="<?php echo $value; ?>" style="width:400px;" />
    <?php
    }

    /**
     * Validate and save the webhook URL to options
     * Send a test message to verify the webhook
     */
    public function validate_webhook_and_save($input)
    {
        $input = esc_url_raw(trim($input));

        if (empty($input) || !filter_var($input, FILTER_VALIDATE_URL)) {
            add_settings_error(
                'service_tracker_slack_webhook',
                'invalid-webhook',
                'Please enter a valid Slack Webhook URL.',
                'error'
            );
            return get_option('service_tracker_slack_webhook', '');
        }

        // Test the webhook by sending a test message
        require_once plugin_dir_path(__FILE__) . 'SlackApi.php';
        $slack_api = new SlackApi($input);
        $test_message = "This is a test message. Slack Webhook URL is valid.";
        if (!$slack_api->send_message($test_message)) {
            add_settings_error(
                'service_tracker_slack_webhook',
                'invalid-webhook',
                'Failed to send test message. Please check the Webhook URL and try again.',
                'error'
            );
            return get_option('service_tracker_slack_webhook', '');
        }

        add_settings_error(
            'service_tracker_slack_webhook',
            'valid-webhook',
            'Slack Webhook URL saved successfully.',
            'updated'
        );

        return $input;
    }

    public function render_settings_page()
    {
    ?>
        <div class="wrap">
            <h1>Service Tracker</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('service_tracker_options_group');
                do_settings_sections('service-tracker');
                ?>
                <?php submit_button('Save Webhook'); ?>
            </form>
        </div>
<?php
    }
}
