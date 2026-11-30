<?php
/**
 * Removes the plugin settings when the plugin is deleted from the WordPress admin.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('deevulga_settings');
