<?php

/**
 * Plugin Name: Kufar Scraper
 * Description: Скачивает объявления с kufar.by, сохраняет в БД и предоставляет вывод через REST API / шорткод / шаблон.
 * Version: 0.1
 * Author: Ваше Имя
 * Text Domain: kufar-scraper
 */

if (!defined('ABSPATH')) {
    exit;
}

define('KS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KS_PLUGIN_FILE', __FILE__);
define('KS_PLUGIN_VERSION', '0.1');

require_once KS_PLUGIN_DIR . 'src/class-ks-plugin.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-activator.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-db.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-settings.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-scraper.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-cron.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-rest.php';
require_once KS_PLUGIN_DIR . 'src/class-ks-shortcode.php';

// init plugin
add_action('plugins_loaded', array('KS_Plugin', 'get_instance'));

// activation / deactivation hooks
register_activation_hook(__FILE__, array('KS_Activator', 'activate'));
register_deactivation_hook(__FILE__, array('KS_Activator', 'deactivate'));
