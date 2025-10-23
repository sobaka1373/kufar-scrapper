<?php
/**
 * Plugin Name: Kufar Scraper
 * Description: Плагин для парсинга объявлений с сайта kufar.by и сохранения их в базу данных.
 * Version: 1.0.0
 * Author: Vladislav Savitski
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Определяем константы
 */
define('KS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('KS_PLUGIN_VERSION', '1.0.0');

// Подключаем классы
require_once KS_PLUGIN_DIR . 'src/class-ks-db.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-cron.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-activator.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-plugin.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-settings.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-scraper.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-rest.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-shortcode.php';

/**
 * Запуск плагина
 */
// Регистрируем хуки активации/деактивации
register_activation_hook( __FILE__, ['KS_Activator', 'activate'] );
register_deactivation_hook( __FILE__, ['KS_Activator', 'deactivate'] );

// Запуск плагина
function ks_run_plugin() {
    $plugin = new KS_Plugin();
    $plugin->run();
}
add_action( 'plugins_loaded', 'ks_run_plugin' );