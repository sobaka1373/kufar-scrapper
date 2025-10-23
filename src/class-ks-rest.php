<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_REST {
    private static $instance = null;
    private $namespace = 'kufar-scraper/v1';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            add_action( 'rest_api_init', array( self::$instance, 'register_routes' ) );
        }
        return self::$instance;
    }

    public function register_routes() {
        register_rest_route( $this->namespace, '/listings', array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_listings' ),
            'args' => array(
                'category' => array( 'required' => false ),
                'city' => array( 'required' => false ),
                'per_page' => array( 'required' => false, 'default' => 20 ),
                'page' => array( 'required' => false, 'default' => 1 ),
            ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( $this->namespace, '/fetch', array(
            'methods' => 'POST',
            'callback' => array( $this, 'trigger_fetch' ),
            'permission_callback' => function() {
                return current_user_can( 'manage_options' );
            }
        ) );
    }

    public function get_listings( $request ) {
        $params = $request->get_params();
        $per_page = intval( $params['per_page'] ?? 20 );
        $page = max( 1, intval( $params['page'] ?? 1 ) );
        $offset = ( $page - 1 ) * $per_page;

        $db = KS_DB::get_instance();
        $items = $db->query_listings( array(
            'category' => $params['category'] ?? '',
            'city'     => $params['city'] ?? '',
            'limit'    => $per_page,
            'offset'   => $offset,
        ) );

        // unserialize raw_data if needed
        foreach ( $items as &$it ) {
            if ( ! empty( $it['raw_data'] ) ) {
                $it['raw_data'] = maybe_unserialize( $it['raw_data'] );
            }
        }

        return rest_ensure_response( $items );
    }

    public function trigger_fetch( $request ) {
        $scraper = KS_Scraper::get_instance();
        $count = $scraper->fetch_and_store();
        return rest_ensure_response( array( 'added' => $count ) );
    }
}
