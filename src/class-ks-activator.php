<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Activator {
    public static function activate() {
        // create DB table
        KS_DB::get_instance()->create_table();

        // default options
        $defaults = array(
            'base_url' => 'https://www.kufar.by/',
            'category' => '',
            'filters'  => '',
            'cron_enabled' => false,
            'cron_interval' => 'hourly', // or 'twicedaily', 'daily'
        );
        add_option( 'ks_options', $defaults );

        // schedule cron if enabled
        $opts = get_option( 'ks_options', $defaults );
        if ( ! empty( $opts['cron_enabled'] ) ) {
            KS_Cron::get_instance()->schedule();
        }
    }

    public static function deactivate() {
        // clear scheduled event
        KS_Cron::get_instance()->unschedule();
        // do not delete data by default
    }
}
