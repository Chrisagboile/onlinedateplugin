<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Matching
{
    private string $swipes_table;
    private string $matches_table;
    private string $profiles_table;

    public function __construct()
    {
        global $wpdb;

        $this->swipes_table   = $wpdb->prefix . 'ccp_swipes';
        $this->matches_table  = $wpdb->prefix . 'ccp_matches';
        $this->profiles_table = $wpdb->prefix . 'ccp_profiles';

        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route('ccp/v1', '/swipe', [
            'methods' => 'POST',
            'callback' => [$this, 'swipe'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ccp/v1', '/matches', [
            'methods' => 'GET',
            'callback' => [$this, 'get_matches'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ccp/v1', '/discover', [
            'methods' => 'GET',
            'callback' => [$this, 'discover'],
            'permission_callback' => function () {
                return is_user_logged_in();
            }
        ]);

        register_rest_route('ccp/v1', '/search', [
            'methods' => 'GET',
            'callback' => [$this, 'search_profiles'],
            'permission_callback' => '__return_true'
        ]);
    }

    /**
     * LIKE / PASS
     */
    public function swipe(WP_REST_Request $request)
    {
        global $wpdb;

        $user_id   = get_current_user_id();
        $target_id = intval($request->get_param('target_id'));
        $action    = sanitize_text_field(
            $request->get_param('action')
        );

        if (!in_array($action, ['like', 'pass'])) {

            return new WP_Error(
                'invalid_action',
                'Invalid swipe action'
            );
        }

        $wpdb->insert(
            $this->swipes_table,
            [
                'user_id' => $user_id,
                'target_id' => $target_id,
                'action' => $action,
                'created_at' => current_time('mysql')
            ]
        );

        if ($action === 'like') {

            $match = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id
                     FROM {$this->swipes_table}
                     WHERE user_id=%d
                     AND target_id=%d
                     AND action='like'
                     LIMIT 1",
                    $target_id,
                    $user_id
                )
            );

            if ($match) {

                $compatibility =
                    $this->calculate_compatibility(
                        $user_id,
                        $target_id
                    );

                $this->create_match(
                    $user_id,
                    $target_id,
                    $compatibility
                );

                return rest_ensure_response([
                    'success' => true,
                    'matched' => true,
                    'compatibility' => $compatibility
                ]);
            }
        }

        return rest_ensure_response([
            'success' => true,
            'matched' => false
        ]);
    }

    /**
     * DISCOVER PROFILES
     */
    public function discover()
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $profiles = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$this->profiles_table}
                 WHERE user_id != %d
                 ORDER BY RAND()
                 LIMIT 25",
                $user_id
            ),
            ARRAY_A
        );

        return rest_ensure_response($profiles);
    }

    /**
     * USER MATCHES
     */
    public function get_matches()
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $matches = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$this->matches_table}
                 WHERE user_one=%d
                 OR user_two=%d
                 ORDER BY matched_at DESC",
                $user_id,
                $user_id
            ),
            ARRAY_A
        );

        return rest_ensure_response([
            'success' => true,
            'matches' => $matches
        ]);
    }

    /**
     * PROFILE SEARCH
     */
    public function search_profiles(
        WP_REST_Request $request
    ) {
        global $wpdb;

        $gender = sanitize_text_field(
            $request->get_param('gender')
        );

        $location = sanitize_text_field(
            $request->get_param('location')
        );

        $sql = "
            SELECT *
            FROM {$this->profiles_table}
            WHERE 1=1
        ";

        $params = [];

        if (!empty($gender)) {
            $sql .= " AND gender=%s";
            $params[] = $gender;
        }

        if (!empty($location)) {
            $sql .= " AND location LIKE %s";
            $params[] = '%' . $location . '%';
        }

        $sql .= " LIMIT 100";

        $results = empty($params)
            ? $wpdb->get_results($sql, ARRAY_A)
            : $wpdb->get_results(
                $wpdb->prepare($sql, ...$params),
                ARRAY_A
            );

        return rest_ensure_response([
            'success' => true,
            'results' => $results
        ]);
    }

    /**
     * CREATE MATCH
     */
    private function create_match(
        int $user_one,
        int $user_two,
        float $compatibility
    ): void {

        global $wpdb;

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id
                 FROM {$this->matches_table}
                 WHERE
                 (user_one=%d AND user_two=%d)
                 OR
                 (user_one=%d AND user_two=%d)",
                $user_one,
                $user_two,
                $user_two,
                $user_one
            )
        );

        if ($exists) {
            return;
        }

        $wpdb->insert(
            $this->matches_table,
            [
                'user_one' => $user_one,
                'user_two' => $user_two,
                'status' => 'matched',
                'compatibility_score' => $compatibility,
                'matched_at' => current_time('mysql')
            ]
        );
    }

    /**
     * COMPATIBILITY ENGINE
     */
    private function calculate_compatibility(
        int $user_a,
        int $user_b
    ): float {

        global $wpdb;

        $a = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$this->profiles_table}
                 WHERE user_id=%d",
                $user_a
            ),
            ARRAY_A
        );

        $b = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$this->profiles_table}
                 WHERE user_id=%d",
                $user_b
            ),
            ARRAY_A
        );

        if (!$a || !$b) {
            return 50;
        }

        $score = 50;

        if (
            !empty($a['location']) &&
            !empty($b['location']) &&
            strtolower($a['location']) === strtolower($b['location'])
        ) {
            $score += 20;
        }

        if (
            !empty($a['gender']) &&
            !empty($b['gender']) &&
            strtolower($a['gender']) !== strtolower($b['gender'])
        ) {
            $score += 10;
        }

        return min($score, 100);
    }
}

new CCP_Matching();