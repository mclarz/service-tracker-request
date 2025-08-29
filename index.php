<?php

/**
 * Plugin Name: Service Tracker Request
 * Description: A plugin to handle service tracker requests and send notification to slack.
 * Author: Jesus Lara
 * Version: 1.0.0
 */


if (!defined('ABSPATH')) exit;

require_once plugin_dir_path(__FILE__) . 'class/ServiceTracker.php';
require_once plugin_dir_path(__FILE__) . 'class/ServiceRequest.php';
require_once plugin_dir_path(__FILE__) . 'class/AdminListView.php';
require_once plugin_dir_path(__FILE__) . 'class/ServiceRequest_ShortCode.php';

add_action('plugins_loaded', function () {
    // setting for webhook url
    new ServiceTracker();
    // CPT for service requests
    new ServiceRequest();
    // custom admin list view
    new ServiceRequest_AdminListView();
    // shortcode to display requests to users
    new ServiceRequest_ShortCode();
});
