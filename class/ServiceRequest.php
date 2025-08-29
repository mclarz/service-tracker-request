<?php


class ServiceRequest
{
    const ACTION_ADD = 'add';

    private array $service_types = [
        'Web Development',
        'UI Design',
        'Hosting',
    ];

    private array $priorities = [
        'low'    => 'Low',
        'medium' => 'Medium',
        'high'   => 'High'
    ];

    private array $statuses = [
        'open'        => 'Open',
        'in_progress' => 'In Progress',
        'complete'      => 'Complete'
    ];


    public function __construct()
    {
        add_action('init', [$this, 'register_cpt']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta']);
        add_shortcode('service_requests', [$this, 'render_client_requests']);
    }

    public function render_client_requests()
    {
        if (!is_user_logged_in()) {
            return '<p>Please log in to view your service requests.</p>';
        }

        $user_id = get_current_user_id();

        // Query only this user’s posts
        $args = [
            'post_type'      => 'service_request',
            'post_status'    => 'publish',
            'author'         => $user_id,
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $requests = get_posts($args);

        if (empty($requests)) {
            return "<p>No service requests found.</p>";
        }
        ob_start();
?>
        <table class="service-requests-table" style="width:100%; border-collapse: collapse; margin-top:10px;">
            <thead>
                <tr style="border-bottom: 2px solid #ccc;">
                    <th style="text-align:left; padding:8px;">Date</th>
                    <th style="text-align:left; padding:8px;">Service Type</th>
                    <th style="text-align:left; padding:8px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <?php
                    $service_type = get_post_meta($request->ID, '_service_type', true);
                    $status       = get_post_meta($request->ID, '_status', true);
                    ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding:8px;"><?php echo esc_html(get_the_date('', $request)); ?></td>
                        <td style="padding:8px;"><?php echo esc_html($service_type); ?></td>
                        <td style="padding:8px;"><?php echo esc_html($status); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php
        return ob_get_clean();
    }

    /**
     * Register the custom post type
     */
    public function register_cpt()
    {
        $labels = [
            'name'               => 'Service Requests',
            'singular_name'      => 'Service Request',
            'menu_name'          => 'Service Requests',
            'name_admin_bar'     => 'Service Request',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Service Request',
            'new_item'           => 'New Service Request',
            'edit_item'          => 'Edit Service Request',
            'view_item'          => 'View Service Request',
            'all_items'          => 'All Service Requests',
            'search_items'       => 'Search Service Requests',
            'not_found'          => 'No Service Requests found.',
            'not_found_in_trash' => 'No Service Requests found in Trash.',
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'has_archive'        => true,
            'show_in_menu'       => true,
            'menu_position'      => 6,
            'menu_icon'          => 'dashicons-clipboard',
            'supports'           => ['title', 'editor'],
        ];

        register_post_type('service_request', $args);
    }

    /**
     * Add custom meta boxes
     */
    public function add_meta_boxes()
    {
        add_meta_box(
            'service_request_details',
            'Service Request Details',
            [$this, 'render_meta_box'],
            'service_request',
            'normal',
            'high'
        );
    }

    /**
     * Render the meta box fields for the service request
     * @param WP_Post $post The post object
     */
    public function render_meta_box($post)
    {
        $screen = get_current_screen();
        wp_nonce_field('save_service_request', 'service_request_nonce');


        $client_name = get_post_meta($post->ID, '_client_name', true);
        $email       = get_post_meta($post->ID, '_email', true);
        $service     = get_post_meta($post->ID, '_service_type', true);
        $priority    = get_post_meta($post->ID, '_priority', true);
        $status      = get_post_meta($post->ID, '_status', true);
        $desc        = get_post_meta($post->ID, '_description', true);
    ?>
        <table class="form-table">
            <tr>
                <th><label for="client_name">Client Name</label></th>
                <td><input type="text" name="client_name" id="client_name"
                        value="<?php echo esc_attr($client_name); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="email">Email</label></th>
                <td><input type="email" name="email" id="email"
                        value="<?php echo esc_attr($email); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="service_type">Service Type</label></th>
                <td>
                    <select name="service_type" id="service_type">
                        <option value=""><?php _e('Select', 'service-tracker'); ?></option>
                        <?php foreach ($this->service_types as $label): ?>
                            <option value="<?php echo esc_attr($label); ?>" <?php selected($service, $label); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="priority">Priority</label></th>
                <td>
                    <select name="priority" id="priority">
                        <option value=""><?php _e('Select', 'service-tracker'); ?></option>
                        <?php foreach ($this->priorities as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($priority, $key); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <?php if ($screen->action !== self::ACTION_ADD) { ?>
                <tr>
                    <th><label for="status">Status</label></th>
                    <td>
                        <select name="status" id="status">
                            <?php foreach ($this->statuses as $key => $label): ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            <?php } ?>
            <tr>
                <th><label for="description">Description</label></th>
                <td>
                    <textarea name="description" id="description" rows="4" class="large-text"><?php echo esc_textarea($desc); ?></textarea>
                </td>
            </tr>
        </table>
<?php
    }

    /**
     * Save payload to the database
     */
    public function save_meta($post_id)
    {
        if (!isset($_POST['service_request_nonce']) || !wp_verify_nonce($_POST['service_request_nonce'], 'save_service_request')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $fields = [
            'client_name' => '_client_name',
            'email'       => '_email',
            'service_type' => '_service_type',
            'priority'    => '_priority',
            'status'      => '_status',
            'description' => '_description'
        ];

        // set status by default to 'open' for new requests

        if (get_post_type($post_id) === 'service_request') {
            $current_status = get_post_meta($post_id, '_status', true);
            if (empty($current_status)) {
                update_post_meta($post_id, '_status', 'open');
            }
        }

        foreach ($fields as $form_field => $meta_key) {
            if (isset($_POST[$form_field])) {
                if ($form_field === 'status') {
                    if ($_POST[$form_field] === 'complete') {
                        require_once plugin_dir_path(__FILE__) . 'SlackApi.php';
                        // Send Slack notification
                        $webhook_url = get_option('service_tracker_slack_webhook');

                        if (empty($webhook_url)) {
                            error_log("Slack webhook URL is not set. Cannot send notification");
                        }
                        $slack_api   = new SlackApi($webhook_url);
                        $email       = isset($_POST['email']) ? sanitize_email($_POST['email']) : 'N/A';
                        $service     = isset($_POST['service_type']) ? sanitize_text_field($_POST['service_type']) : 'N/A';
                        $message = "🎉 Service request #{$post_id} completed for {$email} ({$service})";
                        $sent = $slack_api->send_message($message);

                        if (!$sent) {
                            error_log("[Service Tracker] Failed to send Slack notification for post {$post_id}.");
                        }
                    }
                    update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$form_field]));
                } else if ($form_field === 'description') {
                    update_post_meta($post_id, $meta_key, sanitize_textarea_field($_POST[$form_field]));
                } else {
                    update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$form_field]));
                }
            }
        }
    }
}
