<?php
if (!defined('ABSPATH')) exit;

class ServiceRequest_AdminListView
{

    private string $post_type = 'service_request';
    private string $status_meta = '_status';
    private string $priority_meta = '_priority';
    private array $statuses  = ['Open', 'In Progress', 'Complete'];
    private array $priorities = ['Low', 'Medium', 'High'];

    const COMPLETE_STATUS = 'complete';

    public function __construct()
    {
        // Columns
        add_filter("manage_{$this->post_type}_posts_columns", [$this, 'columns']);
        add_action("manage_{$this->post_type}_posts_custom_column", [$this, 'column_content'], 10, 2);

        // Filters
        add_action('restrict_manage_posts', [$this, 'filters']);
        add_action('pre_get_posts', [$this, 'apply_filters']);

        // Bulk actions
        add_filter("bulk_actions-edit-{$this->post_type}", [$this, 'bulk_actions']);
        add_filter("handle_bulk_actions-edit-{$this->post_type}", [$this, 'handle_bulk_actions'], 10, 3);
        add_action('admin_notices', [$this, 'bulk_notice']);

        // Quick Edit support
        add_action('quick_edit_custom_box', [$this, 'quick_edit'], 10, 2);
        add_action('save_post_' . $this->post_type, [$this, 'save_quick_edit']);
    }

    /* ---------- Columns ---------- */
    public function columns($cols)
    {
        $new = [];
        foreach ($cols as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new['priority'] = __('Priority', 'service-tracker');
                $new['status']   = __('Status', 'service-tracker');
            }
        }
        return $new;
    }

    public function column_content($col, $post_id)
    {
        if ($col === 'priority') {
            echo esc_html(get_post_meta($post_id, $this->priority_meta, true));
        }
        if ($col === 'status') {
            echo esc_html(get_post_meta($post_id, $this->status_meta, true));
        }
    }

    /**
     * Filters above the list table
     */
    public function filters($post_type)
    {
        if ($post_type !== $this->post_type) return;

        $sel_status   = $_GET['service_status'] ?? '';
        $sel_priority = $_GET['service_priority'] ?? '';

        // Status filter
        echo '<select name="service_status">';
        echo '<option value="">' . esc_html__('All Statuses', 'service-tracker') . '</option>';
        foreach ($this->statuses as $s) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr($s),
                selected($sel_status, $s, false),
                esc_html($s)
            );
        }
        echo '</select>';

        // Priority filter
        echo '<select name="service_priority">';
        echo '<option value="">' . esc_html__('All Priorities', 'service-tracker') . '</option>';
        foreach ($this->priorities as $p) {
            printf(
                '<option value="%s" %s>%s</option>',
                esc_attr($p),
                selected($sel_priority, $p, false),
                esc_html($p)
            );
        }
        echo '</select>';
    }

    /**
     * Apply the filters to the query
     */
    public function apply_filters($q)
    {
        if (!is_admin() || !$q->is_main_query()) return;
        if ($q->get('post_type') !== $this->post_type) return;

        $meta_query = [];

        if (!empty($_GET['service_status'])) {
            $meta_query[] = [
                'key'   => $this->status_meta,
                'value' => sanitize_text_field($_GET['service_status']),
            ];
        }

        if (!empty($_GET['service_priority'])) {
            $meta_query[] = [
                'key'   => $this->priority_meta,
                'value' => sanitize_text_field($_GET['service_priority']),
            ];
        }

        if ($meta_query) {
            $q->set('meta_query', $meta_query);
        }

        // show only posts by current user
        $q->set('author', get_current_user_id());
    }

    /**
     * Add new bulk actions for satus updates
     */
    public function bulk_actions($actions)
    {
        $actions['sr_mark_new']        = __('Mark as Open', 'service-tracker');
        $actions['sr_mark_progress']   = __('Mark as In Progress', 'service-tracker');
        $actions['sr_mark_completed']  = __('Mark as Completed', 'service-tracker');
        return $actions;
    }


    /**
     * Handle the bulk action to update status process
     */
    public function handle_bulk_actions($redirect_to, $action, $post_ids)
    {
        $map = [
            'sr_mark_new'       => 'open',
            'sr_mark_progress'  => 'in_progress',
            'sr_mark_completed' => 'complete',
        ];
        if (!isset($map[$action])) return $redirect_to;

        $count = 0;
        foreach ($post_ids as $post_id) {
            update_post_meta($post_id, $this->status_meta, $map[$action]);
            $count++;
        }
        return add_query_arg([
            'sr_bulk_updated' => $count,
            'sr_bulk_status'  => rawurlencode($map[$action]),
        ], $redirect_to);
    }

    /**
     * show admin notice after status update
     */
    public function bulk_notice()
    {
        if (!isset($_GET['sr_bulk_updated'])) return;
        $count  = intval($_GET['sr_bulk_updated']);
        $status = sanitize_text_field($_GET['sr_bulk_status']);
        printf(
            '<div class="notice notice-success is-dismissible"><p>%d request(s) updated to <strong>%s</strong>.</p></div>',
            $count,
            esc_html($status)
        );
    }

    /**
     * Handle quick edit  - adding status and priority fields
     */
    public function quick_edit($col, $post_type)
    {
        if ($post_type !== $this->post_type) return;

        if ($col === 'status') {
?>
            <fieldset class="inline-edit-col-left">
                <div class="inline-edit-col">
                    <label>
                        <span class="title"><?php _e('Service Status', 'service-tracker'); ?></span>
                        <select name="sr_status">
                            <option value=""><?php _e('Select'); ?></option>
                            <?php foreach ($this->statuses as $s): ?>
                                <option value="<?php echo esc_attr($s); ?>"><?php echo esc_html($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </fieldset>
        <?php
        }

        if ($col === 'priority') {
        ?>
            <fieldset class="inline-edit-col-left">
                <div class="inline-edit-col">
                    <label>
                        <span class="title"><?php _e('Priority', 'service-tracker'); ?></span>
                        <select name="sr_priority">
                            <option value=""><?php _e('Select'); ?></option>
                            <?php foreach ($this->priorities as $p): ?>
                                <option value="<?php echo esc_attr($p); ?>"><?php echo esc_html($p); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </fieldset>
<?php
        }
    }

    /**
     * handle saving of quick edit for status and priority
     */
    public function save_quick_edit($post_id)
    {
        if (!current_user_can('edit_post', $post_id)) return;

        if (isset($_POST['sr_status']) && $_POST['sr_status'] !== '') {
            if (strtolower($_POST['sr_status']) === self::COMPLETE_STATUS) {
                // send notification to slack
                require_once plugin_dir_path(__FILE__) . 'SlackApi.php';
                // Send Slack notification
                $webhook_url = get_option('service_tracker_slack_webhook');

                if (empty($webhook_url)) {
                    error_log("Slack webhook URL is not set. Cannot send notification");
                }
                $slack_api   = new SlackApi($webhook_url);
                $email  = !empty(get_post_meta($post_id, '_email', true)) ? sanitize_email($email) : 'Unknown';
                $service  = !empty(get_post_meta($post_id, '_service_type', true)) ? sanitize_email($email) : 'N/A';
                $message = "🎉 Service request #{$post_id} completed for {$email} ({$service})";
                $sent = $slack_api->send_message($message);

                if (!$sent) {
                    error_log("[Service Tracker] Failed to send Slack notification for post {$post_id}.");
                }
            }
            update_post_meta($post_id, $this->status_meta, sanitize_text_field($_POST['sr_status']));
        }
        if (isset($_POST['sr_priority']) && $_POST['sr_priority'] !== '') {
            update_post_meta($post_id, $this->priority_meta, sanitize_text_field($_POST['sr_priority']));
        }
    }
}
