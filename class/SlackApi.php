<?php

class SlackApi
{
    private $webhook_url;

    public function __construct($webhook_url)
    {
        $this->webhook_url = $webhook_url;
    }

    public function send_message($message)
    {
        $payload = json_encode(['text' => $message]);

        $args = [
            'body'        => $payload,
            'headers'     => ['Content-Type' => 'application/json'],
            'timeout'     => 15,
            'redirection' => 5,
            'httpversion' => '1.0',
            'blocking'    => true,
            'sslverify'   => false,
        ];

        $response = wp_remote_post($this->webhook_url, $args);

        if (is_wp_error($response)) {
            return false;
        }

        return wp_remote_retrieve_response_code($response) === 200;
    }
}
