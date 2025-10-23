<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_DB {
    private static $instance = null;
    private $table;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table = $wpdb->prefix . 'ks_listings';
    }

    public function get_table_name() {
        return $this->table;
    }

    public function create_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$this->table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            external_id varchar(100) NOT NULL,
            title text NOT NULL,
            price varchar(100) DEFAULT NULL,
            city varchar(200) DEFAULT NULL,
            category varchar(200) DEFAULT NULL,
            url text NOT NULL,
            raw_data longtext DEFAULT NULL,
            inserted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY external_id_unique (external_id(100))
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    public function insert_listing( $data ) {
        global $wpdb;
        $table = $this->table;

        // Expect $data to contain 'external_id', 'title', 'price', 'city', 'category', 'url', 'raw_data'
        $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE external_id = %s", $data['external_id'] ) );
        if ( $exists ) {
            return false;
        }

        $inserted = $wpdb->insert( $table, array(
            'external_id' => $data['external_id'],
            'title'       => $data['title'],
            'price'       => $data['price'],
            'city'        => $data['city'],
            'category'    => $data['category'],
            'url'         => $data['url'],
            'raw_data'    => maybe_serialize( $data['raw_data'] ),
            'inserted_at' => current_time( 'mysql' ),
        ) , array( '%s','%s','%s','%s','%s','%s','%s' ) );

        return $inserted ? $wpdb->insert_id : false;
    }

    public function query_listings( $args = array() ) {
        global $wpdb;
        $table = $this->table;

        $where = array();
        $params = array();

        if ( ! empty( $args['category'] ) ) {
            $where[] = "category = %s";
            $params[] = $args['category'];
        }
        if ( ! empty( $args['city'] ) ) {
            $where[] = "city = %s";
            $params[] = $args['city'];
        }

        $where_sql = '';
        if ( ! empty( $where ) ) {
            $where_sql = 'WHERE ' . implode( ' AND ', $where );
        }

        $limit = ! empty( $args['limit'] ) ? intval( $args['limit'] ) : 20;
        $offset = ! empty( $args['offset'] ) ? intval( $args['offset'] ) : 0;

        $sql = $wpdb->prepare( "SELECT * FROM {$table} {$where_sql} ORDER BY inserted_at DESC LIMIT %d OFFSET %d", array_merge( $params, array( $limit, $offset ) ) );
        return $wpdb->get_results( $sql, ARRAY_A );
    }
}
