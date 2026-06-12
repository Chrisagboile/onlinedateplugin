<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Email
{
    public function send_verification_email(
        int $user_id
    ): bool {

        $user = get_userdata($user_id);

        if (!$user) {
            return false;
        }

        $token = wp_generate_password(
            64,
            false
        );

        update_user_meta(
            $user_id,
            'ccp_email_token',
            $token
        );

        $url = add_query_arg([
            'uid' => $user_id,
            'token' => $token
        ], site_url('/verify-email'));

        $subject = __('Verify Your Account', 'cupid-connect-pro');

        $message = "
            <h2>Welcome to CupidConnect</h2>
            <p>Please verify your account.</p>
            <p><a href='{$url}'>Verify Email</a></p>
        ";

        return wp_mail(
            $user->user_email,
            $subject,
            $message,
            ['Content-Type: text/html; charset=UTF-8']
        );
    }

    public function send_password_reset(
        int $user_id
    ): bool {

        $user = get_userdata($user_id);

        if (!$user) {
            return false;
        }

        $token = wp_generate_password(
            64,
            false
        );

        update_user_meta(
            $user_id,
            'ccp_reset_token',
            $token
        );

        update_user_meta(
            $user_id,
            'ccp_reset_expires',
            time() + HOUR_IN_SECONDS
        );

        $url = add_query_arg([
            'uid' => $user_id,
            'token' => $token
        ], site_url('/reset-password'));

        return wp_mail(
            $user->user_email,
            __('Password Reset', 'cupid-connect-pro'),
            "Reset password: {$url}"
        );
    }
}