<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_API
{
    public function __construct()
    {
        add_action(
            'rest_api_init',
            [$this, 'register_routes']
        );
    }

    public function register_routes(): void
    {
        register_rest_route(
            'ccp/v1',
            '/health',
            [
                'methods' => 'GET',
                'callback' => [$this, 'health_check'],
                'permission_callback' => '__return_true'
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/verify-email',
            [
                'methods' => 'POST',
                'callback' => [$this, 'verify_email'],
                'permission_callback' => '__return_true'
            ]
        );
    }

    public function health_check(): WP_REST_Response
    {
        return new WP_REST_Response([
            'status' => 'ok',
            'plugin' => 'CupidConnect Pro',
            'version' => CCP_VERSION
        ]);
    }

    public function verify_email(
        WP_REST_Request $request
    ) {

        $user_id = (int) $request->get_param('uid');
        $token = sanitize_text_field(
            $request->get_param('token')
        );

        $saved = get_user_meta(
            $user_id,
            'ccp_email_token',
            true
        );

        if ($saved !== $token) {

            return new WP_Error(
                'invalid_token',
                'Invalid verification token',
                ['status' => 403]
            );
        }

        update_user_meta(
            $user_id,
            'ccp_email_verified',
            1
        );

        delete_user_meta(
            $user_id,
            'ccp_email_token'
        );

        return new WP_REST_Response([
            'success' => true
        ]);
    }
}