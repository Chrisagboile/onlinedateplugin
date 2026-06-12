<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Profile
{
    private string $table;

    public function __construct()
    {
        global $wpdb;

        $this->table = $wpdb->prefix . 'ccp_profiles';

        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route('ccp/v1', '/profile', [
            'methods' => 'GET',
            'callback' => [$this, 'get_profile'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ccp/v1', '/profile', [
            'methods' => 'POST',
            'callback' => [$this, 'save_profile'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ccp/v1', '/profile/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'view_profile'],
            'permission_callback' => '__return_true'
        ]);
    }

    public function get_profile()
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $profile = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table}
                 WHERE user_id = %d",
                $user_id
            ),
            ARRAY_A
        );

        return rest_ensure_response([
            'success' => true,
            'profile' => $profile
        ]);
    }

    public function view_profile(WP_REST_Request $request)
    {
        global $wpdb;

        $user_id = intval($request['id']);

        $profile = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table}
                 WHERE user_id = %d",
                $user_id
            ),
            ARRAY_A
        );

        if (!$profile) {

            return new WP_Error(
                'profile_not_found',
                'Profile not found',
                ['status' => 404]
            );
        }

        return rest_ensure_response([
            'success' => true,
            'profile' => $profile
        ]);
    }

    public function save_profile(WP_REST_Request $request)
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $data = [
            'user_id' => $user_id,
            'display_name' => sanitize_text_field(
                $request->get_param('display_name')
            ),
            'gender' => sanitize_text_field(
                $request->get_param('gender')
            ),
            'birthdate' => sanitize_text_field(
                $request->get_param('birthdate')
            ),
            'location' => sanitize_text_field(
                $request->get_param('location')
            ),
            'bio' => wp_kses_post(
                $request->get_param('bio')
            )
        ];

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id
                 FROM {$this->table}
                 WHERE user_id = %d",
                $user_id
            )
        );

        if ($exists) {

            $wpdb->update(
                $this->table,
                $data,
                ['user_id' => $user_id]
            );

        } else {

            $wpdb->insert(
                $this->table,
                $data
            );
        }

        return rest_ensure_response([
            'success' => true,
            'message' => 'Profile saved successfully'
        ]);
    }

    public static function profile_completion(
        int $user_id
    ): int {

        global $wpdb;

        $table = $wpdb->prefix . 'ccp_profiles';

        $profile = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE user_id=%d",
                $user_id
            ),
            ARRAY_A
        );

        if (!$profile) {
            return 0;
        }

        $fields = [
            'display_name',
            'gender',
            'birthdate',
            'location',
            'bio'
        ];

        $completed = 0;

        foreach ($fields as $field) {

            if (!empty($profile[$field])) {
                $completed++;
            }
        }

        return intval(
            ($completed / count($fields)) * 100
        );
    }
}

new CCP_Profile();