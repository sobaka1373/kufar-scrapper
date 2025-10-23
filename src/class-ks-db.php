<?php
/**
 * Database handler for Kufar Scraper
 */

if (!defined('ABSPATH')) {
    exit;
}

class KS_DB {

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'kufar_ads';
    }

    public function create_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$this->table_name} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        kufar_id VARCHAR(50) NOT NULL,
        title TEXT NOT NULL,
        price VARCHAR(50) DEFAULT NULL,
        link TEXT NOT NULL,
        region VARCHAR(100) DEFAULT NULL,
        date VARCHAR(50) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY kufar_id (kufar_id)
    ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }


    public function insert_ad($ad) {
        global $wpdb;

        if (empty($ad['link'])) return false;

        $wpdb->insert(
            $this->table_name,
            [
                'kufar_id' => $ad['kufar_id'],
                'link'   => $ad['link'],
                'title'  => $ad['title'] ?? '',
                'price'  => $ad['price'] ?? '',
                'region' => $ad['region'] ?? '',
                'date'   => $ad['date'] ?? '',
            ],
            [
                '%s','%s','%s','%s','%s'
            ]
        );

        return $wpdb->insert_id;
    }

    public function get_ads($limit = 10) {
        global $wpdb;
        $sql = $wpdb->prepare("SELECT * FROM {$this->table_name} ORDER BY id DESC LIMIT %d", $limit);
        return $wpdb->get_results($sql);
    }

    public function ad_exists($link) {
        global $wpdb;
        $row = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$this->table_name} WHERE link = %s", $link));
        return !empty($row);
    }
}
