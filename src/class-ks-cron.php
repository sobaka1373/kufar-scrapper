<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Cron {
    private static $instance = null;
    const HOOK = 'ks_cron_fetch_hook';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    private function init() {
        add_action( self::HOOK, array( $this, 'run_cron' ) );
    }

    public function schedule( $interval = 'hourly' ) {
        // unschedule first
        $this->unschedule();

        if ( ! in_array( $interval, array( 'hourly', 'twicedaily', 'daily' ), true ) ) {
            $interval = 'hourly';
        }

        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), $interval, self::HOOK );
        }
    }

    public function unschedule() {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }
    }

    public function run_cron() {
        $scraper = KS_Scraper::get_instance();
        $added = $scraper->fetch_and_store();
        // можно логировать результат в опцию или лог
        update_option( 'ks_last_cron_run', array( 'time' => current_time( 'mysql' ), 'added' => $added ) );
    }
}
