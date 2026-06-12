<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Security
{
    public function __construct()
    {
        add_action('init', [$this, 'security_headers']);
        add_filter('authenticate', [$this, 'limit_login_attempts'], 30, 3);
    }

    public function security_headers(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    public function limit_login_attempts(
        $user,
        string $username,
        string $password
    ) {

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        $key = 'ccp_login_' . md5($ip);

        $attempts = (int) get_transient($key);

        if ($attempts >= 5) {

            return new WP_Error(
                'too_many_attempts',
                __('Too many login attempts. Try again later.', 'cupid-connect-pro')
            );
        }

        if (is_wp_error($user)) {

            set_transient(
                $key,
                $attempts + 1,
                HOUR_IN_SECONDS
            );
        }

        return $user;
    }

    public static function verify_nonce(string $nonce): bool
    {
        return wp_verify_nonce(
            $nonce,
            'wp_rest'
        ) !== false;
    }
}