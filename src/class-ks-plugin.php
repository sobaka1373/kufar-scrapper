<?php
/**
 * Main plugin class — Kufar Scraper
 */

if (!defined('ABSPATH')) {
    exit;
}

class KS_Plugin {

    /** @var KS_DB */
    private $db;

    /** @var KS_Settings */
    private $settings;

    /** @var KS_Scraper */
    private $scraper;

    /** @var KS_Cron */
    private $cron;

    /** @var KS_REST */
    private $rest;

    /** @var KS_Shortcode */
    private $shortcode;

    /**
     * Запуск плагина
     */
    public function run() {
        // Инициализация зависимостей
        $this->load_dependencies();

        // Регистрация административного меню
        add_action('admin_menu', [$this, 'register_admin_menu']);

        // Подключаем REST, шорткоды, крон и т.п.
        add_action('init', [$this, 'init_components']);
        $this->register_ajax();
    }

    /**
     * Подключение зависимостей
     */
    private function load_dependencies() {
        $this->db        = new KS_DB();
        $this->settings  = new KS_Settings();
        $this->scraper   = new KS_Scraper($this->db);
        $this->cron      = new KS_Cron($this->scraper);
        $this->rest      = new KS_REST($this->db);
        $this->shortcode = new KS_Shortcode($this->db);
    }

    /**
     * Регистрация пунктов меню
     */
    public function register_admin_menu() {
        add_menu_page(
            __('Kufar Scraper', 'kufar-scraper'),
            __('Kufar Scraper', 'kufar-scraper'),
            'manage_options',
            'kufar-scraper',
            [$this, 'render_admin_page'],
            'dashicons-search',
            80
        );

        add_submenu_page(
            'kufar-scraper',
            __('Settings', 'kufar-scraper'),
            __('Settings', 'kufar-scraper'),
            'manage_options',
            'ks_settings',
            [$this->settings, 'render_settings_page']
        );

        add_submenu_page(
            'kufar-scraper',
            __('Scraper Sandbox', 'kufar-scraper'),
            __('Scraper Sandbox', 'kufar-scraper'),
            'manage_options',
            'ks_sandbox',
            [$this, 'render_sandbox_page']
        );
    }

    /**
     * Рендер основной страницы плагина
     */
    public function render_admin_page() {
        echo '<div class="wrap"><h1>Kufar Scraper</h1><p>Добро пожаловать! Выберите действие в меню слева.</p></div>';
    }

    /**
     * Рендер страницы песочницы (sandbox)
     */
    public function render_sandbox_page() {
        $ads = $this->db->get_ads(10);
        include KS_PLUGIN_DIR . 'src/views/admin-page.php';
    }

    /**
     * Инициализация компонентов (REST, шорткоды, крон)
     */
    public function init_components() {
        $this->shortcode->register();
        $this->rest->register_routes();
        $this->cron->register_cron_jobs();
    }

    private function register_ajax() {
        // Для авторизованных пользователей
        add_action('wp_ajax_ks_fetch_ads_ajax', [$this, 'handle_fetch_ads_ajax']);
        add_action('wp_ajax_nopriv_ks_fetch_ads_ajax', [$this, 'handle_fetch_ads_ajax']);
    }

    public function handle_fetch_ads_ajax() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Нет доступа');
        }

        $options = get_option('ks_scraper_settings', []);
        $base_url = $options['base_url'] ?? '';
        $region = $options['region'] ?? '';
        $category = $options['category'] ?? '';
        $filters  = $options['filters'] ?? '';

        $fetched = $this->scraper->fetch_ads(10, $base_url, $region, $category, $filters);

        wp_send_json_success(['count' => count($fetched)]);
    }

}
