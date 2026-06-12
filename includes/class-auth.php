<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Auth
{
    public function __construct()
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route('ccp/v1', '/register', [
            'methods' => 'POST',
            'callback' => [$this, 'register'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('ccp/v1', '/login', [
            'methods' => 'POST',
            'callback' => [$this, 'login'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('ccp/v1', '/logout', [
            'methods' => 'POST',
            'callback' => [$this, 'logout'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);
    }

    public function register(WP_REST_Request $request)
    {
        $email = sanitize_email($request->get_param('email'));
        $password = $request->get_param('password');
        $username = sanitize_user($request->get_param('username'));

        if (email_exists($email)) {
            return new WP_Error(
                'email_exists',
                'Email already registered',
                ['status' => 400]
            );
        }

        $user_id = wp_create_user(
            $username,
            $password,
            $email
        );

        if (is_wp_error($user_id)) {
            return $user_id;
        }

        update_user_meta(
            $user_id,
            'ccp_email_verified',
            0
        );

        if (class_exists('CCP_Email')) {
            (new CCP_Email())->send_verification_email($user_id);
        }

        return rest_ensure_response([
            'success' => true,
            'user_id' => $user_id
        ]);
    }

    public function login(WP_REST_Request $request)
    {
        $creds = [
            'user_login' => sanitize_text_field(
                $request->get_param('username')
            ),
            'user_password' => $request->get_param('password'),
            'remember' => true
        ];

        $user = wp_signon($creds);

        if (is_wp_error($user)) {
            return $user;
        }

        return rest_ensure_response([
            'success' => true,
            'user_id' => $user->ID
        ]);
    }

    public function logout()
    {
        wp_logout();

        return rest_ensure_response([
            'success' => true
        ]);
    }
}

new CCP_Auth();