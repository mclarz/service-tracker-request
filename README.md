# Service Tracker Request

A WordPress plugin to manage service requests and send notifications to Slack when requests are completed.

## Features

- Custom post type for service requests
- Admin interface for managing requests, priorities, and statuses
- User-facing shortcode to view their own requests
- Slack integration for notifications when requests are marked as complete

## Setup Instructions

### 1. Install the Plugin

1. Copy the `service-tracker-request` folder into your WordPress site's `wp-content/plugins/` directory.
2. In the WordPress admin dashboard, go to **Plugins** and activate **Service Tracker Request**.

### 2. Create a Slack Incoming Webhook

1. Go to your Slack workspace and visit: [Slack Incoming Webhooks](https://api.slack.com/messaging/webhooks)
2. Click **Create your Slack app** and choose **From Scratch** (or select an existing app).
3. Give your app a Name and Select workspace where you want to installed it.
4. Go to **Incoming Weebhooks** and toggle Activate **Incoming Webhooks** .
5. Click **Add New Webhook URL to Workspace**.
6. Pick channel and click **allow**
7. Copy the generated webhook URL.

### 3. Configure the Slack Webhook in WordPress

1. In the WordPress admin dashboard, go to **Settings > Service Tracker**.
2. Paste your Slack Webhook URL into the **Slack Webhook URL** field.
3. Click **Save Webhook**. A test message will be sent to your Slack channel to verify the connection.

### 4. Usage

- **Admin:** Manage service requests from the WordPress admin menu (**Service Requests**).
- **Users:** Use the `[service_requests]` shortcode on any page content to let logged-in users view their own requests.
- **Slack:** When a request is marked as "Complete", a notification will be sent to your configured Slack channel.

## Development

- Custom post type and meta fields are defined in [`ServiceRequest`](service-tracker-request/class/ServiceRequest.php).
- Slack integration is handled by [`SlackApi`](service-tracker-request/class/SlackApi.php).
- Admin list view enhancements are in [`ServiceRequest_AdminListView`](service-tracker-request/class/AdminListView.php).

## Output

### Actuall slack message in the channel

- A test message will be sent to your Slack channel to verify the connection
- A message when the service requests are marked as complete
  ![alt text](image.png)

## License

MIT License

---

Created by Jesus Lara
