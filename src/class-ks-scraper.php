<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Scraper {
    private $db;

    public function __construct( $db ) {
        $this->db = $db;
    }

    public function fetch_ads($limit = 10, $base_url = '', $region = '', $category = '', $filters = '') {

        if ($category != '') {
            $url = rtrim($base_url, '/') . '/' . trim($region, '/') . '/' . trim($category, '/') . ($filters ? '?' . ltrim($filters, '?') : '');
        } else {
            $url = rtrim($base_url, '/') . '/' . trim($region, '/') . ($filters ? '?' . ltrim($filters, '?') : '');
        }

        // Получаем HTML
        $html = $this->get_html($url);
        if (!$html) return [];

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // Находим блок с объявлениями
        $cards = $xpath->query('//div/section');

        $ads = [];
        $count = 0;

        foreach ($cards as $section) {
            if ($count >= $limit) break;

            // Ссылка на объявление
            $linkNode = $xpath->query('.//a[contains(@class,"styles_wrapper")]', $section);
            if ($linkNode->length === 0) continue;
            $link = $linkNode->item(0)->getAttribute('href');

            // Проверяем есть ли уже в базе
            if ($this->db->ad_exists($link)) continue;

            $kufarId = $this->extract_kufar_id($link);

            // Название
            $titleNode = $xpath->query('.//h3[contains(@class,"styles_title")]', $section);
            $title = $titleNode->length ? trim($titleNode->item(0)->textContent) : '';

            // Цена
            $priceNode = $xpath->query('.//p[contains(@class,"styles_price")]/span', $section);
            $price = $priceNode->length ? trim($priceNode->item(0)->textContent) : '';

            // Локация
            $regionNode = $xpath->query('.//p[contains(@class,"styles_region")]', $section);
            $region = $regionNode->length ? trim($regionNode->item(0)->textContent) : '';


            $ad = [
                'kufar_id' => $kufarId,
                'link'   => $link,
                'title'  => $title,
                'price'  => $price,
                'region' => $region,
            ];

            // Сохраняем в базу
            $this->db->insert_ad($ad);

            $ads[] = (object)$ad;
            $count++;
        }

        return $ads;
    }

    /**
     * Получаем HTML страницы
     */
    private function get_html($url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $html = curl_exec($ch);
        curl_close($ch);

        return $html;
    }

    public function handle_ajax_request() {
        $ads = $this->fetch_ads();
        wp_send_json_success( $ads );
    }

    function extract_kufar_id( string $url ) : ?string {
        // Разбираем URL
        $parts = parse_url( $url );
        if ( ! isset( $parts['path'] ) ) {
            return null;
        }

        // Получаем путь, например "/item/1036658577"
        $path = trim( $parts['path'], '/' );
        $segments = explode( '/', $path );

        // Ищем сегмент, который является числовым ID
        foreach ( $segments as $segment ) {
            if ( preg_match( '/^\d+$/', $segment ) ) {
                return $segment;
            }
        }

        return null; // ID не найден
    }
}
