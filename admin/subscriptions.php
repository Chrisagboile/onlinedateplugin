<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$table = $wpdb->prefix . 'ccp_subscriptions';

$subs = $wpdb->get_results(
    "SELECT * FROM {$table} ORDER BY id DESC LIMIT 200",
    ARRAY_A
);

?>

<div class="wrap">

    <h1>Subscriptions Overview</h1>

    <table class="widefat striped">

        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Plan</th>
                <th>Gateway</th>
                <th>Status</th>
                <th>Started</th>
                <th>Expires</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($subs): ?>

            <?php foreach ($subs as $s): ?>

                <tr>
                    <td><?php echo esc_html($s['id']); ?></td>
                    <td>
                        <?php
                            $u = get_user_by('ID', $s['user_id']);
                            echo esc_html($u ? $u->user_login : 'Unknown');
                        ?>
                    </td>
                    <td><?php echo esc_html($s['plan']); ?></td>
                    <td><?php echo esc_html($s['gateway']); ?></td>
                    <td><?php echo esc_html($s['status']); ?></td>
                    <td><?php echo esc_html($s['started_at']); ?></td>
                    <td><?php echo esc_html($s['expires_at']); ?></td>
                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr><td colspan="7">No subscriptions found</td></tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>