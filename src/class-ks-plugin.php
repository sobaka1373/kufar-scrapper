<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Plugin {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    public function init() {
        // init DB (ensures class loaded)
        KS_DB::get_instance();

        // settings page
        KS_Settings::get_instance();

        // register cron hooks & schedule
        KS_Cron::get_instance();

        // register REST endpoints
        KS_REST::get_instance();

        // shortcode
        KS_Shortcode::get_instance();

        // example: add admin menu for manual run
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
    }

    public function register_admin_menu() {
        add_submenu_page(
            'options-general.php',
            __( 'Kufar Scraper', 'kufar-scraper' ),
            __( 'Kufar Scraper', 'kufar-scraper' ),
            'manage_options',
            'kufar-scraper',
            array( $this, 'render_admin_page' )
        );
    }

    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_POST['ks_manual_fetch'] ) && check_admin_referer( 'ks_manual_fetch_action', 'ks_manual_fetch_nonce' ) ) {
            $scraper = KS_Scraper::get_instance();
            $count = $scraper->fetch_and_store();
            echo '<div class="notice notice-success"><p>' . sprintf( __( 'Показано / сохранено %d объявлений', 'kufar-scraper' ), intval( $count ) ) . '</p></div>';
        }

        include KS_PLUGIN_DIR . 'src/views/admin-page.php';
    }
}
