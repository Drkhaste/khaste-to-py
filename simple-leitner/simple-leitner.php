<?php
/**
 * Plugin Name: Simple Custom Leitner
 * Description: یک سیستم جعبه لایتنر ۳ مرحله‌ای ساده با قابلیت پشتیبانی HTML و مدیریت زمان اختصاصی کاربران.
 * Version: 1.1
 * Author: Your Name
 * Text Domain: simple-leitner
 */

if (!defined('ABSPATH')) exit;

class Simple_Leitner_Plugin {

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'sl_user_progress';

        $this->define_constants();
        $this->includes();

        // Hooks
        register_activation_hook(__FILE__, array($this, 'activate_plugin'));

        // Initialize Admin and Frontend
        new Simple_Leitner_Admin();
        new Simple_Leitner_Frontend();
    }

    private function define_constants() {
        define('SL_PLUGIN_DIR', plugin_dir_path(__FILE__));
        define('SL_PLUGIN_URL', plugin_dir_url(__FILE__));
    }

    private function includes() {
        require_once SL_PLUGIN_DIR . 'admin/admin.php';
        require_once SL_PLUGIN_DIR . 'frontend/frontend.php';
    }

    /**
     * Activation & DB Creation
     */
    public function activate_plugin() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $this->table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            card_id bigint(20) NOT NULL,
            box_id bigint(20) NOT NULL,
            next_review datetime DEFAULT '0000-00-00 00:00:00',
            last_status tinyint(1) DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY user_card (user_id, card_id),
            KEY box_user_time (box_id, user_id, next_review)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

new Simple_Leitner_Plugin();
