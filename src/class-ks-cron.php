<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Защита от прямого доступа
}

class KS_Cron {

    // Название крон-хука
    private $fetch_ads_hook = 'ks_fetch_ads_cron';

    /**
     * Конструктор: регистрируем action для hook
     */
    public function __construct() {
        add_action( $this->fetch_ads_hook, [ $this, 'fetch_ads' ] );
    }

    /**
     * Регистрируем CRON задачи (например при активации плагина)
     */
    public function register_cron_jobs() {
        if ( ! wp_next_scheduled( $this->fetch_ads_hook ) ) {
            wp_schedule_event( time(), 'hourly', $this->fetch_ads_hook ); // запуск каждый час
        }
    }

    /**
     * Очистка всех запланированных задач
     */
    public function clear_scheduled_hooks() {
        $timestamp = wp_next_scheduled( $this->fetch_ads_hook );
        while ( $timestamp ) {
            wp_unschedule_event( $timestamp, $this->fetch_ads_hook );
            $timestamp = wp_next_scheduled( $this->fetch_ads_hook );
        }
    }

    /**
     * Метод, который будет выполняться по крону
     */
    public function fetch_ads() {
        // Здесь будет логика вызова парсера
        // Пример:
        // $scraper = new KS_Scraper();
        // $scraper->fetch_and_save_ads();
    }
}
