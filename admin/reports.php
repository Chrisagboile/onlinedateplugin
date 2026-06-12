<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$messages = $wpdb->prefix . 'ccp_messages';
$profiles = $wpdb->prefix . 'ccp_profiles';

$latest_messages = $wpdb->get_results(
    "SELECT * FROM {$messages} ORDER BY id DESC LIMIT 50",
    ARRAY_A
);

?>

<div class="wrap">

    <h1>Reports & Moderation</h1>

    <h2>Recent Messages (Moderation Feed)</h2>

    <table class="widefat striped">

        <thead>
            <tr>
                <th>ID</th>
                <th>Sender</th>
                <th>Message</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($latest_messages as $msg): ?>

            <tr>
                <td><?php echo esc_html($msg['id']); ?></td>
                <td>User #<?php echo esc_html($msg['sender_id']); ?></td>
                <td><?php echo esc_html(wp_trim_words($msg['message'], 12)); ?></td>
                <td><?php echo esc_html($msg['created_at']); ?></td>
            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>