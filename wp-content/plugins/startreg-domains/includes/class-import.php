<?php
/**
 * Product Import from ResellerClub API
 *
 * Imports product catalog into reseller_product CPT.
 * Based on GoDaddy wp-reseller-store import architecture.
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_Import {

    private $api;

    /**
     * Known ResellerClub product categories with display info
     */
    private static $product_catalog = array(
        'domorder' => array(
            'title'    => 'Регистрация доменов',
            'type'     => 'domain',
            'category' => 'Домены',
            'icon'     => 'dashicons-admin-site',
            'desc'     => 'Регистрация доменных имён в 800+ зонах',
        ),
        'hosting' => array(
            'title'    => 'Хостинг Linux',
            'type'     => 'hosting',
            'category' => 'Хостинг',
            'icon'     => 'dashicons-cloud',
            'desc'     => 'Shared хостинг на базе Linux',
        ),
        'resellerhosting' => array(
            'title'    => 'Реселлер хостинг',
            'type'     => 'hosting',
            'category' => 'Хостинг',
            'icon'     => 'dashicons-networking',
            'desc'     => 'Хостинг для перепродажи — создавайте свои пакеты',
        ),
        'vps' => array(
            'title'    => 'VPS серверы',
            'type'     => 'server',
            'category' => 'Серверы',
            'icon'     => 'dashicons-desktop',
            'desc'     => 'Виртуальные выделенные серверы',
        ),
        'dedserver' => array(
            'title'    => 'Выделенные серверы',
            'type'     => 'server',
            'category' => 'Серверы',
            'icon'     => 'dashicons-database',
            'desc'     => 'Физические выделенные серверы',
        ),
        'ssl' => array(
            'title'    => 'SSL-сертификаты',
            'type'     => 'ssl',
            'category' => 'Безопасность',
            'icon'     => 'dashicons-lock',
            'desc'     => 'SSL/TLS сертификаты для защиты сайтов',
        ),
        'email' => array(
            'title'    => 'Корпоративная почта',
            'type'     => 'email',
            'category' => 'Email',
            'icon'     => 'dashicons-email',
            'desc'     => 'Email на вашем домене',
        ),
        'sitebuilder' => array(
            'title'    => 'Конструктор сайтов',
            'type'     => 'sitebuilder',
            'category' => 'Сайты',
            'icon'     => 'dashicons-admin-customizer',
            'desc'     => 'Создание сайтов без программирования',
        ),
        'sitelock' => array(
            'title'    => 'SiteLock защита',
            'type'     => 'security',
            'category' => 'Безопасность',
            'icon'     => 'dashicons-shield',
            'desc'     => 'Защита сайта от вредоносного ПО',
        ),
        'codeguard' => array(
            'title'    => 'CodeGuard бэкапы',
            'type'     => 'backup',
            'category' => 'Безопасность',
            'icon'     => 'dashicons-backup',
            'desc'     => 'Автоматическое резервное копирование',
        ),
    );

    public function __construct() {
        $this->api = new StarReg_ResellerClub_API();
    }

    /**
     * Import all products from ResellerClub API
     *
     * @return array Result with counts
     */
    public function import_all() {
        $pricing = $this->api->get_customer_pricing();

        if (!$pricing['success']) {
            return array(
                'success' => false,
                'error'   => 'Не удалось получить каталог продуктов: ' . ($pricing['error'] ?? 'unknown'),
            );
        }

        $imported = 0;
        $updated = 0;
        $errors = array();

        foreach ($pricing['data'] as $product_key => $plans) {
            $result = $this->import_product($product_key, $plans);

            if ($result['action'] === 'imported') {
                $imported++;
            } elseif ($result['action'] === 'updated') {
                $updated++;
            } elseif ($result['action'] === 'error') {
                $errors[] = $product_key . ': ' . $result['error'];
            }
        }

        return array(
            'success'  => true,
            'imported' => $imported,
            'updated'  => $updated,
            'errors'   => $errors,
        );
    }

    /**
     * Import a single product
     *
     * @param string $product_key ResellerClub product key
     * @param array  $plans       Pricing plans from API
     * @return array
     */
    public function import_product($product_key, $plans) {
        // Get catalog info or build generic one
        $catalog = isset(self::$product_catalog[$product_key])
            ? self::$product_catalog[$product_key]
            : array(
                'title'    => ucfirst(str_replace(array('-', '_'), ' ', $product_key)),
                'type'     => 'other',
                'category' => 'Другое',
                'icon'     => 'dashicons-admin-generic',
                'desc'     => 'Продукт ResellerClub: ' . $product_key,
            );

        // Extract lowest price from plans
        $price = $this->extract_lowest_price($plans);

        // Check if already imported
        $existing = $this->find_existing_product($product_key);

        if ($existing) {
            return $this->update_product($existing, $product_key, $plans, $price, $catalog);
        }

        return $this->create_product($product_key, $plans, $price, $catalog);
    }

    /**
     * Create new product post
     */
    private function create_product($product_key, $plans, $price, $catalog) {
        $post_id = wp_insert_post(array(
            'post_type'    => StarReg_Post_Type::SLUG,
            'post_title'   => $catalog['title'],
            'post_content' => $catalog['desc'],
            'post_status'  => 'publish',
            'post_excerpt' => $catalog['desc'],
        ));

        if (is_wp_error($post_id)) {
            return array('action' => 'error', 'error' => $post_id->get_error_message());
        }

        // Save meta
        $this->save_product_meta($post_id, $product_key, $plans, $price, $catalog);

        // Assign category taxonomy
        $this->assign_category($post_id, $catalog['category']);

        return array('action' => 'imported', 'post_id' => $post_id);
    }

    /**
     * Update existing product
     */
    private function update_product($post_id, $product_key, $plans, $price, $catalog) {
        // Update pricing and API data only, don't overwrite manual edits to title/content
        $this->save_product_meta($post_id, $product_key, $plans, $price, $catalog);

        return array('action' => 'updated', 'post_id' => $post_id);
    }

    /**
     * Save product meta data
     */
    private function save_product_meta($post_id, $product_key, $plans, $price, $catalog) {
        update_post_meta($post_id, '_startreg_product_key', $product_key);
        update_post_meta($post_id, '_startreg_product_type', $catalog['type']);
        update_post_meta($post_id, '_startreg_price', $price['regular']);
        update_post_meta($post_id, '_startreg_sale_price', $price['sale']);
        update_post_meta($post_id, '_startreg_term', $price['term']);
        update_post_meta($post_id, '_startreg_plan_id', $price['plan_id']);
        update_post_meta($post_id, '_startreg_features', wp_json_encode($this->extract_features($plans)));
        update_post_meta($post_id, '_startreg_last_sync', current_time('mysql'));
        update_post_meta($post_id, '_startreg_imported', '1');
        update_post_meta($post_id, '_startreg_api_data', wp_json_encode($plans));
    }

    /**
     * Assign taxonomy category
     */
    private function assign_category($post_id, $category_name) {
        if (!term_exists($category_name, StarReg_Post_Type::TAXONOMY_CATEGORY)) {
            wp_insert_term($category_name, StarReg_Post_Type::TAXONOMY_CATEGORY);
        }

        wp_set_object_terms($post_id, $category_name, StarReg_Post_Type::TAXONOMY_CATEGORY);
    }

    /**
     * Find existing product by product_key
     *
     * @return int|false Post ID or false
     */
    private function find_existing_product($product_key) {
        $posts = get_posts(array(
            'post_type'      => StarReg_Post_Type::SLUG,
            'meta_key'       => '_startreg_product_key',
            'meta_value'     => $product_key,
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ));

        return !empty($posts) ? $posts[0] : false;
    }

    /**
     * Extract lowest price from pricing plans
     *
     * ResellerClub pricing structure varies per product type:
     * - Domains: { "addnewdomain": { "1": price, "2": price }, "renewdomain": { ... } }
     * - Hosting: { "plan_id": { "addhosting": { "1": price } } }
     */
    private function extract_lowest_price($plans) {
        $lowest = PHP_FLOAT_MAX;
        $term = '1 год';
        $plan_id = '';

        if (!is_array($plans)) {
            return array('regular' => 0, 'sale' => 0, 'term' => '', 'plan_id' => '');
        }

        foreach ($plans as $key => $value) {
            if (!is_array($value)) {
                continue;
            }

            // Check if this is a direct action (addnewdomain, renewdomain, etc.)
            if (isset($value['1'])) {
                $p = floatval($value['1']);
                if ($p > 0 && $p < $lowest) {
                    $lowest = $p;
                    $term = '1 год';
                    $plan_id = $key;
                }
                continue;
            }

            // Nested plans (hosting etc.)
            foreach ($value as $action => $periods) {
                if (!is_array($periods)) {
                    continue;
                }
                foreach ($periods as $months => $p) {
                    $p = floatval($p);
                    if ($p > 0 && $p < $lowest) {
                        $lowest = $p;
                        $plan_id = $key;
                        $term = $this->months_to_label(intval($months));
                    }
                }
            }
        }

        return array(
            'regular' => ($lowest < PHP_FLOAT_MAX) ? $lowest : 0,
            'sale'    => 0,
            'term'    => $term,
            'plan_id' => $plan_id,
        );
    }

    /**
     * Extract features/plans list from API data
     */
    private function extract_features($plans) {
        $features = array();

        if (!is_array($plans)) {
            return $features;
        }

        foreach ($plans as $key => $value) {
            if (is_array($value)) {
                $features[] = array(
                    'key'  => $key,
                    'name' => ucfirst(str_replace(array('-', '_'), ' ', $key)),
                );
            }
        }

        return $features;
    }

    /**
     * Convert months number to human label
     */
    private function months_to_label($months) {
        if ($months <= 0) {
            return '';
        }
        if ($months === 1) {
            return '1 месяц';
        }
        if ($months < 12) {
            return $months . ' мес.';
        }
        $years = intdiv($months, 12);
        if ($years === 1) {
            return '1 год';
        }
        return $years . ' лет';
    }

    /**
     * Get the known product catalog (for admin UI)
     */
    public static function get_product_catalog() {
        return self::$product_catalog;
    }

    /**
     * Delete all imported products
     */
    public function delete_all_imported() {
        $posts = get_posts(array(
            'post_type'      => StarReg_Post_Type::SLUG,
            'meta_key'       => '_startreg_imported',
            'meta_value'     => '1',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ));

        $deleted = 0;
        foreach ($posts as $post_id) {
            wp_delete_post($post_id, true);
            $deleted++;
        }

        return array('success' => true, 'deleted' => $deleted);
    }
}
