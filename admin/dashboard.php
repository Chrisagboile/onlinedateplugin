<?php

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$users_table = $wpdb->users;
$profiles_table = $wpdb->prefix . 'ccp_profiles';
$matches_table = $wpdb->prefix . 'ccp_matches';
$subs_table = $wpdb->prefix . 'ccp_subscriptions';

$total_users = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$users_table}");
$total_profiles = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$profiles_table}");
$total_matches = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$matches_table}");
$total_subs = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$subs_table}");

?>

<div class="wrap">

    <h1>CupidConnect Dashboard</h1>

    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-top:20px;">

        <div class="card">
            <h2>Users</h2>
            <p><?php echo esc_html($total_users); ?></p>
        </div>

        <div class="card">
            <h2>Profiles</h2>
            <p><?php echo esc_html($total_profiles); ?></p>
        </div>

        <div class="card">
            <h2>Matches</h2>
            <p><?php echo esc_html($total_matches); ?></p>
        </div>

        <div class="card">
            <h2>Subscriptions</h2>
            <p><?php echo esc_html($total_subs); ?></p>
        </div>

    </div>

</div>