<?php
class ServiceRequest_ShortCode
{

    /**
     * Shortcode to display service requests for the logged-in user
     */
    private $post_type = 'service_request';

    public function __construct()
    {
        add_shortcode('service_requests', [$this, 'render_shortcode']);
    }

    public function render_shortcode($atts)
    {
        if (!is_user_logged_in()) { // if the user is not logged in
            return '<p>You must be logged in to view your service requests.</p>';
        }

        $user = wp_get_current_user();
        $email = $user->user_email;

        $args = [
            'post_type'      => $this->post_type,
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => '_email',
                    'value'   => $email,
                    'compare' => '=',
                ],
            ],
            'orderby' => 'date',
            'order'   => 'DESC',
        ];

        $query = new WP_Query($args);

        if (!$query->have_posts()) {
            return '<p>No service requests found.</p>';
        }

        ob_start();
?>
        <table class="service-requests-table" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="border:1px solid #ccc; padding:5px;">Date</th>
                    <th style="border:1px solid #ccc; padding:5px;">Service Type</th>
                    <th style="border:1px solid #ccc; padding:5px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($query->have_posts()) : $query->the_post(); ?>
                    <tr>
                        <td style="border:1px solid #ccc; padding:5px;"><?php echo esc_html(get_the_date()); ?></td>
                        <td style="border:1px solid #ccc; padding:5px;"><?php echo esc_html(get_post_meta(get_the_ID(), '_service_type', true)); ?></td>
                        <td style="border:1px solid #ccc; padding:5px;"><?php echo esc_html(get_post_meta(get_the_ID(), '_status', true)); ?></td>
                    </tr>
                <?php endwhile;
                wp_reset_postdata(); ?>
            </tbody>
        </table>
<?php
        return ob_get_clean();
    }
}
