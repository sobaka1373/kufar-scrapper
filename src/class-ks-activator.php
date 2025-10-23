<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Activator {
    public static function activate() {
        // Создаем объект БД и таблицу
        $db = new KS_DB();
        $db->create_table();

        // Дефолтные опции
        $defaults = array(
            'base_url' => 'https://www.kufar.by/',
            'region' => '',
            'category' => '',
            'filters'  => '',
            'cron_enabled' => false,
            'cron_interval' => 'hourly', // or 'twicedaily', 'daily'
        );
        add_option( 'ks_options', $defaults );

        // schedule cron if enabled
        $opts = get_option( 'ks_options', $defaults );
        if ( ! empty( $opts['cron_enabled'] ) ) {
            $cron = new KS_Cron();
            $cron->register_cron_jobs();
        }
    }

    public static function deactivate() {
        $cron = new KS_Cron();
        $cron->clear_scheduled_hooks();
    }

}
