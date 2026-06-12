<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Payment
{
    private string $subscriptions_table;
    private string $transactions_table;

    public function __construct()
    {
        global $wpdb;

        $this->subscriptions_table =
            $wpdb->prefix . 'ccp_subscriptions';

        $this->transactions_table =
            $wpdb->prefix . 'ccp_transactions';

        add_action(
            'rest_api_init',
            [$this, 'register_routes']
        );
    }

    public function register_routes(): void
    {
        register_rest_route(
            'ccp/v1',
            '/subscription/plans',
            [
                'methods' => 'GET',
                'callback' => [$this, 'plans'],
                'permission_callback' => '__return_true'
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/subscription/create',
            [
                'methods' => 'POST',
                'callback' => [$this, 'create_subscription'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/subscription/cancel',
            [
                'methods' => 'POST',
                'callback' => [$this, 'cancel_subscription'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/subscription/status',
            [
                'methods' => 'GET',
                'callback' => [$this, 'subscription_status'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );
    }

    public function plans()
    {
        return rest_ensure_response([
            [
                'id' => 'basic',
                'name' => 'Basic',
                'price' => 9.99
            ],
            [
                'id' => 'premium',
                'name' => 'Premium',
                'price' => 19.99
            ],
            [
                'id' => 'elite',
                'name' => 'Elite',
                'price' => 39.99
            ]
        ]);
    }

    public function create_subscription(
        WP_REST_Request $request
    ) {
        global $wpdb;

        $user_id =
            get_current_user_id();

        $plan =
            sanitize_text_field(
                $request->get_param('plan')
            );

        $gateway =
            sanitize_text_field(
                $request->get_param('gateway')
            );

        $start =
            current_time('mysql');

        $expires =
            date(
                'Y-m-d H:i:s',
                strtotime('+30 days')
            );

        $wpdb->insert(
            $this->subscriptions_table,
            [
                'user_id' => $user_id,
                'plan' => $plan,
                'gateway' => $gateway,
                'status' => 'active',
                'started_at' => $start,
                'expires_at' => $expires
            ]
        );

        $wpdb->insert(
            $this->transactions_table,
            [
                'user_id' => $user_id,
                'gateway' => $gateway,
                'amount' => $this->plan_price($plan),
                'status' => 'completed',
                'created_at' => $start
            ]
        );

        update_user_meta(
            $user_id,
            'ccp_membership',
            $plan
        );

        return rest_ensure_response([
            'success' => true,
            'plan' => $plan
        ]);
    }

    public function cancel_subscription()
    {
        global $wpdb;

        $user_id =
            get_current_user_id();

        $wpdb->update(
            $this->subscriptions_table,
            [
                'status' => 'cancelled'
            ],
            [
                'user_id' => $user_id
            ]
        );

        delete_user_meta(
            $user_id,
            'ccp_membership'
        );

        return rest_ensure_response([
            'success' => true
        ]);
    }

    public function subscription_status()
    {
        global $wpdb;

        $user_id =
            get_current_user_id();

        $subscription =
            $wpdb->get_row(
                $wpdb->prepare(
                    "
                    SELECT *
                    FROM {$this->subscriptions_table}
                    WHERE user_id=%d
                    ORDER BY id DESC
                    LIMIT 1
                    ",
                    $user_id
                ),
                ARRAY_A
            );

        return rest_ensure_response([
            'subscription' => $subscription
        ]);
    }

    public static function is_premium(
        int $user_id
    ): bool {

        return !empty(
            get_user_meta(
                $user_id,
                'ccp_membership',
                true
            )
        );
    }

    private function plan_price(
        string $plan
    ): float {

        return match ($plan) {

            'premium' => 19.99,
            'elite' => 39.99,
            default => 9.99
        };
    }
}

new CCP_Payment();