<?php
if (!defined('ABSPATH')) exit;

class KS_Settings {

    private $option_name = 'ks_scraper_settings';

    public function __construct() {
        // Регистрируем сохранение настроек
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function register_settings() {
        register_setting($this->option_name, $this->option_name, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize_options'],
            'default' => $this->default_options()
        ]);
    }

    /**
     * Значения по умолчанию
     */
    private function default_options() {
        return [
            'base_url' => 'https://kufar.by',
            'region'   => '',
            'category' => '',
            'filters'  => '',
            'cron_enabled' => false,
            'cron_interval' => 'hourly',
        ];
    }

    /**
     * Простая санитизация опций перед сохранением
     */
    public function sanitize_options($input) {
        $defaults = $this->default_options();
        $output = [];

        $output['base_url'] = isset($input['base_url']) ? esc_url_raw($input['base_url']) : $defaults['base_url'];
        $output['region']   = isset($input['region']) ? sanitize_text_field($input['region']) : $defaults['region'];
        $output['category'] = isset($input['category']) ? sanitize_text_field($input['category']) : $defaults['category'];
        $output['filters']  = isset($input['filters']) ? sanitize_text_field($input['filters']) : $defaults['filters'];

        $output['cron_enabled'] = ! empty($input['cron_enabled']) ? true : false;
        $output['cron_interval'] = isset($input['cron_interval']) ? sanitize_text_field($input['cron_interval']) : $defaults['cron_interval'];

        return $output;
    }

    /**
     * Рендер страницы настроек
     */
    public function render_settings_page() {
        $options = get_option($this->option_name, []);
        // Гарантируем все ключи через wp_parse_args
        $options = wp_parse_args($options, $this->default_options());
        ?>
        <div class="wrap">
            <h1>Kufar Scraper Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields($this->option_name); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="base_url">Base URL</label></th>
                        <td><input type="text" id="base_url" name="<?php echo esc_attr($this->option_name); ?>[base_url]" value="<?php echo esc_attr($options['base_url']); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="region">Region</label></th>
                        <td><input type="text" id="region" name="<?php echo esc_attr($this->option_name); ?>[region]" value="<?php echo esc_attr($options['region']); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="category">Category (path or ID)</label></th>
                        <td><input type="text" id="category" name="<?php echo esc_attr($this->option_name); ?>[category]" value="<?php echo esc_attr($options['category']); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="filters">Filters (query string)</label></th>
                        <td><input type="text" id="filters" name="<?php echo esc_attr($this->option_name); ?>[filters]" value="<?php echo esc_attr($options['filters']); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Enable Cron</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[cron_enabled]" value="1" <?php checked( $options['cron_enabled'], true ); ?>>
                                Enable automatic scraping
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Cron Interval</th>
                        <td>
                            <select name="<?php echo esc_attr($this->option_name); ?>[cron_interval]">
                                <option value="hourly" <?php selected( $options['cron_interval'], 'hourly' ); ?>>Hourly</option>
                                <option value="twicedaily" <?php selected( $options['cron_interval'], 'twicedaily' ); ?>>Twice Daily</option>
                                <option value="daily" <?php selected( $options['cron_interval'], 'daily' ); ?>>Daily</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Сохранить настройки'); ?>
            </form>
        </div>
        <?php
    }
}
