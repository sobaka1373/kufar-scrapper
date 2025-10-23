<?php
if (!defined('ABSPATH')) exit;

class KS_Shortcode {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Регистрация шорткодов
     */
    public function register() {
        add_shortcode('ks_ads', [$this, 'render_shortcode']);
    }

    /**
     * Callback шорткода [ks_ads limit="10"]
     *
     * @param array $atts
     * @return string
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'limit' => 10,
        ], $atts, 'ks_ads');

        $limit = intval($atts['limit']);

        $ads = $this->db->get_ads($limit);

        if (empty($ads)) {
            return '<p>Объявления не найдены.</p>';
        }

        $output = '<div class="ks-ads">';
        $output .= '<ul>';
        foreach ($ads as $ad) {
            $output .= '<li>';
            $output .= '<a href="' . esc_url($ad->link) . '" target="_blank">' . esc_html($ad->title) . '</a>';
            if (!empty($ad->price)) {
                $output .= ' — ' . esc_html($ad->price);
            }
            $output .= '</li>';
        }
        $output .= '</ul>';
        $output .= '</div>';

        return $output;
    }
}
