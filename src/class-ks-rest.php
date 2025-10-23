<?php
if (!defined('ABSPATH')) exit;

class KS_REST {

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Регистрация маршрутов REST API
     */
    public function register_routes() {
        add_action('rest_api_init', function () {
            register_rest_route('ks/v1', '/ads', [
                'methods'  => 'GET',
                'callback' => [$this, 'get_ads'],
                'permission_callback' => function () {
                    return current_user_can('read'); // Можно изменить для публичного доступа
                },
                'args' => [
                    'limit' => [
                        'default' => 10,
                        'validate_callback' => function($param, $request, $key){
                            return is_numeric($param) && $param > 0;
                        }
                    ],
                    'category' => [
                        'required' => false,
                        'sanitize_callback' => 'sanitize_text_field',
                    ]
                ]
            ]);
        });
    }

    /**
     * Callback для GET /wp-json/ks/v1/ads
     */
    public function get_ads($request) {
        $limit = $request->get_param('limit') ?? 10;
        $category = $request->get_param('category') ?? '';

        $ads = $this->db->get_ads($limit);

        // Если есть фильтр по category, можно отфильтровать (пока заглушка)
        if ($category) {
            $ads = array_filter($ads, function($ad) use ($category) {
                // Допустим, $ad->category есть в таблице, пока примитивная заглушка
                return isset($ad->category) && $ad->category === $category;
            });
        }

        return rest_ensure_response($ads);
    }
}
