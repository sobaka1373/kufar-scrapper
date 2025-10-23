<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Settings {
    private static $instance = null;
    private $option_name = 'ks_options';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks() {
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
    }

    public function register_settings() {
        register_setting( $this->option_name, $this->option_name, array( $this, 'sanitize' ) );

        add_settings_section( 'ks_main', __( 'Основные настройки', 'kufar-scraper' ), '__return_false', 'ks_settings' );

        add_settings_field( 'base_url', __( 'Base URL', 'kufar-scraper' ), array( $this, 'field_base_url' ), 'ks_settings', 'ks_main' );
        add_settings_field( 'category', __( 'Category (path or id)', 'kufar-scraper' ), array( $this, 'field_category' ), 'ks_settings', 'ks_main' );
        add_settings_field( 'filters', __( 'Filters (query string)', 'kufar-scraper' ), array( $this, 'field_filters' ), 'ks_settings', 'ks_main' );
        add_settings_field( 'cron_enabled', __( 'Enable Cron', 'kufar-scraper' ), array( $this, 'field_cron_enabled' ), 'ks_settings', 'ks_main' );
        add_settings_field( 'cron_interval', __( 'Cron Interval', 'kufar-scraper' ), array( $this, 'field_cron_interval' ), 'ks_settings', 'ks_main' );
    }

    public function add_settings_page() {
        add_options_page( __( 'Kufar Scraper', 'kufar-scraper' ), __( 'Kufar Scraper', 'kufar-scraper' ), 'manage_options', 'ks_settings', array( $this, 'render_settings_page' ) );
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Kufar Scraper Settings', 'kufar-scraper' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( $this->option_name );
                do_settings_sections( 'ks_settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function sanitize( $input ) {
        $output = array();
        $output['base_url'] = isset( $input['base_url'] ) ? esc_url_raw( $input['base_url'] ) : '';
        $output['category'] = isset( $input['category'] ) ? sanitize_text_field( $input['category'] ) : '';
        $output['filters']  = isset( $input['filters'] ) ? sanitize_text_field( $input['filters'] ) : '';
        $output['cron_enabled'] = ! empty( $input['cron_enabled'] ) ? 1 : 0;
        $output['cron_interval'] = isset( $input['cron_interval'] ) ? sanitize_text_field( $input['cron_interval'] ) : 'hourly';

        // schedule/unschedule as needed
        if ( $output['cron_enabled'] ) {
            KS_Cron::get_instance()->schedule( $output['cron_interval'] );
        } else {
            KS_Cron::get_instance()->unschedule();
        }

        return $output;
    }

    // fields
    public function field_base_url() {
        $opts = get_option( $this->option_name );
        printf( '<input type="text" name="%s[base_url]" value="%s" class="regular-text" />', $this->option_name, esc_attr( $opts['base_url'] ?? '' ) );
    }
    public function field_category() {
        $opts = get_option( $this->option_name );
        printf( '<input type="text" name="%s[category]" value="%s" class="regular-text" />', $this->option_name, esc_attr( $opts['category'] ?? '' ) );
    }
    public function field_filters() {
        $opts = get_option( $this->option_name );
        printf( '<input type="text" name="%s[filters]" value="%s" class="regular-text" /><p class="description">Пример: ?price_from=100&city=minsk</p>', $this->option_name, esc_attr( $opts['filters'] ?? '' ) );
    }
    public function field_cron_enabled() {
        $opts = get_option( $this->option_name );
        printf( '<input type="checkbox" name="%s[cron_enabled]" value="1" %s />', $this->option_name, ! empty( $opts['cron_enabled'] ) ? 'checked' : '' );
    }
    public function field_cron_interval() {
        $opts = get_option( $this->option_name );
        $interval = $opts['cron_interval'] ?? 'hourly';
        $options = array( 'hourly' => 'Hourly', 'twicedaily' => 'Twice Daily', 'daily' => 'Daily' );
        echo '<select name="' . $this->option_name . '[cron_interval]">';
        foreach ( $options as $k => $v ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $interval, $k, false ), esc_html( $v ) );
        }
        echo '</select>';
    }
}
