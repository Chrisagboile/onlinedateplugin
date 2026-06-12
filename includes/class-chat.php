<?php

if (!defined('ABSPATH')) {
    exit;
}

class CCP_Chat
{
    private string $conversations_table;
    private string $messages_table;
    private string $matches_table;

    public function __construct()
    {
        global $wpdb;

        $this->conversations_table =
            $wpdb->prefix . 'ccp_conversations';

        $this->messages_table =
            $wpdb->prefix . 'ccp_messages';

        $this->matches_table =
            $wpdb->prefix . 'ccp_matches';

        add_action(
            'rest_api_init',
            [$this, 'register_routes']
        );
    }

    public function register_routes(): void
    {
        register_rest_route(
            'ccp/v1',
            '/chat/conversations',
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_conversations'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/chat/messages/(?P<conversation>\d+)',
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_messages'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/chat/send',
            [
                'methods' => 'POST',
                'callback' => [$this, 'send_message'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );

        register_rest_route(
            'ccp/v1',
            '/chat/unread-count',
            [
                'methods' => 'GET',
                'callback' => [$this, 'unread_count'],
                'permission_callback' => fn() => is_user_logged_in()
            ]
        );
    }

    /**
     * GET CONVERSATIONS
     */
    public function get_conversations()
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM {$this->conversations_table}
                WHERE user_one=%d
                OR user_two=%d
                ORDER BY updated_at DESC
                ",
                $user_id,
                $user_id
            ),
            ARRAY_A
        );

        return rest_ensure_response([
            'success' => true,
            'conversations' => $results
        ]);
    }

    /**
     * GET MESSAGES
     */
    public function get_messages(
        WP_REST_Request $request
    ) {
        global $wpdb;

        $conversation_id =
            intval($request['conversation']);

        $messages = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM {$this->messages_table}
                WHERE conversation_id=%d
                ORDER BY created_at ASC
                ",
                $conversation_id
            ),
            ARRAY_A
        );

        $wpdb->update(
            $this->messages_table,
            ['is_read' => 1],
            [
                'conversation_id' => $conversation_id,
                'is_read' => 0
            ]
        );

        return rest_ensure_response([
            'success' => true,
            'messages' => $messages
        ]);
    }

    /**
     * SEND MESSAGE
     */
    public function send_message(
        WP_REST_Request $request
    ) {
        global $wpdb;

        $sender =
            get_current_user_id();

        $receiver =
            intval(
                $request->get_param('receiver_id')
            );

        $message =
            sanitize_textarea_field(
                $request->get_param('message')
            );

        if (empty($message)) {

            return new WP_Error(
                'empty_message',
                'Message cannot be empty'
            );
        }

        if (
            !$this->users_are_matched(
                $sender,
                $receiver
            )
        ) {

            return new WP_Error(
                'not_matched',
                'Users must be matched before chatting',
                ['status' => 403]
            );
        }

        $conversation_id =
            $this->get_or_create_conversation(
                $sender,
                $receiver
            );

        $wpdb->insert(
            $this->messages_table,
            [
                'conversation_id' => $conversation_id,
                'sender_id' => $sender,
                'message' => $message,
                'message_type' => 'text',
                'is_read' => 0,
                'created_at' => current_time('mysql')
            ]
        );

        $wpdb->update(
            $this->conversations_table,
            [
                'updated_at' => current_time('mysql')
            ],
            [
                'id' => $conversation_id
            ]
        );

        return rest_ensure_response([
            'success' => true,
            'conversation_id' => $conversation_id
        ]);
    }

    /**
     * UNREAD COUNT
     */
    public function unread_count()
    {
        global $wpdb;

        $user_id = get_current_user_id();

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM {$this->messages_table} m
                INNER JOIN {$this->conversations_table} c
                ON c.id = m.conversation_id
                WHERE
                (
                    c.user_one=%d
                    OR c.user_two=%d
                )
                AND m.sender_id != %d
                AND m.is_read=0
                ",
                $user_id,
                $user_id,
                $user_id
            )
        );

        return rest_ensure_response([
            'unread' => intval($count)
        ]);
    }

    /**
     * MATCH CHECK
     */
    private function users_are_matched(
        int $user_a,
        int $user_b
    ): bool {

        global $wpdb;

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT id
                FROM {$this->matches_table}
                WHERE
                (
                    user_one=%d
                    AND user_two=%d
                )
                OR
                (
                    user_one=%d
                    AND user_two=%d
                )
                LIMIT 1
                ",
                $user_a,
                $user_b,
                $user_b,
                $user_a
            )
        );

        return !empty($exists);
    }

    /**
     * GET OR CREATE CONVERSATION
     */
    private function get_or_create_conversation(
        int $user_a,
        int $user_b
    ): int {

        global $wpdb;

        $conversation = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT id
                FROM {$this->conversations_table}
                WHERE
                (
                    user_one=%d
                    AND user_two=%d
                )
                OR
                (
                    user_one=%d
                    AND user_two=%d
                )
                ",
                $user_a,
                $user_b,
                $user_b,
                $user_a
            )
        );

        if ($conversation) {
            return intval($conversation);
        }

        $wpdb->insert(
            $this->conversations_table,
            [
                'user_one' => $user_a,
                'user_two' => $user_b,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            ]
        );

        return intval($wpdb->insert_id);
    }
}

new CCP_Chat();