<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$users = get_users([
    'number' => 200,
    'orderby' => 'ID',
    'order' => 'DESC'
]);

$profiles_table = $wpdb->prefix . 'ccp_profiles';

?>

<div class="wrap">

    <h1>User Management</h1>

    <table class="widefat striped">

        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Profile Complete</th>
                <th>Verified</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($users as $user): ?>

            <?php
                $verified = get_user_meta($user->ID, 'ccp_email_verified', true);

                $profile = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT * FROM {$profiles_table} WHERE user_id=%d",
                        $user->ID
                    ),
                    ARRAY_A
                );

                $completion = 0;

                if ($profile) {
                    $fields = ['display_name','gender','birthdate','location','bio'];
                    $filled = 0;

                    foreach ($fields as $f) {
                        if (!empty($profile[$f])) $filled++;
                    }

                    $completion = round(($filled / count($fields)) * 100);
                }
            ?>

            <tr>
                <td><?php echo esc_html($user->ID); ?></td>
                <td><?php echo esc_html($user->user_login); ?></td>
                <td><?php echo esc_html($user->user_email); ?></td>
                <td><?php echo esc_html($completion); ?>%</td>
                <td><?php echo $verified ? 'Yes' : 'No'; ?></td>

                <td>
                    <a href="<?php echo esc_url(get_edit_user_link($user->ID)); ?>">Edit</a>
                </td>
            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>