<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

delete_option('ccp_version');

$meta_keys = [
    'ccp_email_verified',
    'ccp_reset_token',
    'ccp_reset_expires'
];

foreach ($meta_keys as $key) {

    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->usermeta}
             WHERE meta_key = %s",
            $key
        )
    );
}

$tables = [
    $wpdb->prefix . 'ccp_profiles',
    $wpdb->prefix . 'ccp_matches',
    $wpdb->prefix . 'ccp_messages'
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}