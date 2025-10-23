<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Shortcode {
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            add_action( 'init', array( self::$instance, 'register' ) );
        }
        return self::$instance;
    }

    public function register() {
        add_shortcode( 'kufar_listings', array( $this, 'render_shortcode' ) );
    }

    /**
     * Attributes:
     * per_page, category, city
     */
    public function render_shortcode( $atts ) {
        $a = shortcode_atts( array(
            'per_page' => 10,
            'category' => '',
            'city' => '',
        ), $atts, 'kufar_listings' );

        $db = KS_DB::get_instance();
        $items = $db->query_listings( array(
            'category' => $a['category'],
            'city'     => $a['city'],
            'limit'    => intval( $a['per_page'] ),
            'offset'   => 0,
        ) );

        if ( empty( $items ) ) {
            return '<p>' . esc_html__( 'Нет объявлений', 'kufar-scraper' ) . '</p>';
        }

        ob_start();
        echo '<ul class="ks-listings">';
        foreach ( $items as $it ) {
            $title = esc_html( $it['title'] );
            $url = esc_url( $it['url'] );
            $price = esc_html( $it['price'] );
            $city = esc_html( $it['city'] );

            printf( '<li class="ks-listing"><a href="%s" target="_blank" rel="noopener noreferrer">%s</a> — %s <span class="ks-city">(%s)</span></li>',
                $url, $title, $price, $city
            );
        }
        echo '</ul>';
        return ob_get_clean();
    }
}
