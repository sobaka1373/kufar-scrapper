<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Admin {
    private $scraper;
    private $db;

    public function __construct( $scraper, $db ) {
        $this->scraper = $scraper;
        $this->db = $db;
    }

    public function register_menu() {
        add_options_page(
            'Kufar Scraper Settings',
            'Kufar Scraper',
            'manage_options',
            'ks_settings',
            [$this, 'render_settings_page']
        );

        add_submenu_page(
            'ks_settings',
            'Scraper Sandbox',
            'Scraper Sandbox',
            'manage_options',
            'ks_sandbox',
            [$this, 'render_sandbox_page']
        );
    }

    public function render_settings_page() {
        include __DIR__ . '/views/admin-page.php';
    }

    public function render_sandbox_page() {
        include __DIR__ . '/views/sandbox-page.php';
    }
}
