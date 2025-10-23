<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class KS_Scraper {
    private static $instance = null;
    private $options_name = 'ks_options';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Выполняет запрос к kufar и парсит результат, затем записывает новые объявления в БД.
     * Возвращает количество добавленных объявлений.
     */
    public function fetch_and_store( $custom_url = '' ) {
        $opts = get_option( $this->options_name, array() );

        $url = $custom_url ?: $this->build_request_url( $opts );

        // Используем WP_Http / wp_remote_get
        $response = wp_remote_get( $url, array( 'timeout' => 20 ) );

        if ( is_wp_error( $response ) ) {
            error_log( 'KS_Scraper: request error: ' . $response->get_error_message() );
            return 0;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== (int) $code ) {
            error_log( "KS_Scraper: unexpected response code {$code}" );
            return 0;
        }

        $body = wp_remote_retrieve_body( $response );
        if ( empty( $body ) ) {
            return 0;
        }

        $listings = $this->parse_listings_from_html( $body );

        if ( empty( $listings ) ) {
            return 0;
        }

        $db = KS_DB::get_instance();
        $added = 0;
        foreach ( $listings as $item ) {
            // expected fields: external_id, title, price, city, category, url, raw_data
            $inserted = $db->insert_listing( $item );
            if ( $inserted ) $added++;
        }

        return $added;
    }

    /**
     * Собирает URL для запроса исходя из настроек
     */
    private function build_request_url( $opts ) {
        $base = trailingslashit( rtrim( $opts['base_url'] ?? 'https://www.kufar.by', '/' ) );
        $category = $opts['category'] ?? '';
        $filters = $opts['filters'] ?? '';

        $url = $base . ltrim( $category, '/' );
        if ( ! empty( $filters ) ) {
            // если фильтры уже начинаются с '?'
            if ( strpos( $filters, '?' ) !== 0 ) {
                $url .= '?' . ltrim( $filters, '?' );
            } else {
                $url .= $filters;
            }
        }
        return $url;
    }

    /**
     * Парсит HTML и возвращает массив объявлений.
     * ВАЖНО: реальная структура kufar.by может меняться — здесь шаблон, который нужно адаптировать.
     * Каждый элемент — массив с keys: external_id, title, price, city, category, url, raw_data.
     */
    public function parse_listings_from_html( $html ) {
        $items = array();

        // Простейшая реализация через DOMDocument/DOMXPath — адаптируй под текущую разметку сайта.
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadHTML( mb_convert_encoding( $html, 'HTML-ENTITIES', 'UTF-8' ) );
        libxml_clear_errors();

        if ( ! $loaded ) {
            return $items;
        }

        $xpath = new DOMXPath( $dom );

        // Пример: найти блоки объявлений. Нужна адаптация.
        // Допустим объявления находятся в элементе с классом 'listing' (пример).
        $nodes = $xpath->query( "//*[contains(@class, 'listing')]" );

        foreach ( $nodes as $node ) {
            // external_id: возьмём из data-id или из url
            $external_id = '';
            if ( $node->hasAttribute( 'data-id' ) ) {
                $external_id = $node->getAttribute( 'data-id' );
            }

            // title
            $titleNode = $xpath->query( ".//*[contains(@class,'title')]", $node );
            $title = $titleNode->length ? trim( $titleNode->item(0)->textContent ) : '';

            // url
            $linkNode = $xpath->query( ".//a[contains(@href,'/by') or contains(@href,'kufar.by')]", $node );
            $url = $linkNode->length ? trim( $linkNode->item(0)->getAttribute('href') ) : '';

            // price
            $priceNode = $xpath->query( ".//*[contains(@class,'price')]", $node );
            $price = $priceNode->length ? trim( $priceNode->item(0)->textContent ) : '';

            // city
            $cityNode = $xpath->query( ".//*[contains(@class,'city')]", $node );
            $city = $cityNode->length ? trim( $cityNode->item(0)->textContent ) : '';

            if ( empty( $external_id ) ) {
                // попробуем вытянуть id из url (пример)
                if ( preg_match( '/\/([0-9A-Za-z_\-]+)\/?$/', $url, $m ) ) {
                    $external_id = $m[1];
                }
            }

            if ( empty( $external_id ) && empty( $title ) ) {
                // невалидный блок
                continue;
            }

            $items[] = array(
                'external_id' => (string) $external_id,
                'title'       => $title,
                'price'       => $price,
                'city'        => $city,
                'category'    => $opts['category'] ?? '',
                'url'         => $url,
                'raw_data'    => array( 'html_snippet' => $dom->saveHTML( $node ) ),
            );
        }

        return $items;
    }
}
