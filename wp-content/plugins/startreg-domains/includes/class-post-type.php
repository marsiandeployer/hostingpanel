<?php
/**
 * Custom Post Type: reseller_product
 *
 * Based on GoDaddy wp-reseller-store architecture,
 * adapted for ResellerClub product catalog.
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_Post_Type {

    const SLUG = 'reseller_product';
    const TAXONOMY_CATEGORY = 'reseller_product_cat';

    /**
     * Initialize
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_type'));
        add_action('init', array(__CLASS__, 'register_taxonomy'));
        add_filter('manage_' . self::SLUG . '_posts_columns', array(__CLASS__, 'admin_columns'));
        add_action('manage_' . self::SLUG . '_posts_custom_column', array(__CLASS__, 'admin_column_content'), 10, 2);
    }

    /**
     * Register Custom Post Type
     */
    public static function register_post_type() {
        $labels = array(
            'name'               => 'Продукты',
            'singular_name'      => 'Продукт',
            'menu_name'          => 'Продукты StarReg',
            'add_new'            => 'Добавить продукт',
            'add_new_item'       => 'Добавить новый продукт',
            'edit_item'          => 'Редактировать продукт',
            'new_item'           => 'Новый продукт',
            'view_item'          => 'Просмотр продукта',
            'search_items'       => 'Поиск продуктов',
            'not_found'          => 'Продукты не найдены',
            'not_found_in_trash' => 'В корзине ничего не найдено',
            'all_items'          => 'Все продукты',
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'show_in_rest'       => true,
            'rest_base'          => 'products',
            'has_archive'        => true,
            'menu_icon'          => 'dashicons-cart',
            'menu_position'      => 31,
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'rewrite'            => array(
                'slug'       => 'products',
                'with_front' => false,
            ),
            'show_in_menu'       => 'startreg-domains',
        );

        register_post_type(self::SLUG, $args);
    }

    /**
     * Register product category taxonomy
     */
    public static function register_taxonomy() {
        $labels = array(
            'name'          => 'Категории продуктов',
            'singular_name' => 'Категория',
            'search_items'  => 'Поиск категорий',
            'all_items'     => 'Все категории',
            'parent_item'   => 'Родительская категория',
            'edit_item'     => 'Редактировать категорию',
            'add_new_item'  => 'Добавить категорию',
            'new_item_name' => 'Новое название категории',
            'menu_name'     => 'Категории',
        );

        register_taxonomy(self::TAXONOMY_CATEGORY, self::SLUG, array(
            'labels'            => $labels,
            'hierarchical'      => true,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => array(
                'slug' => 'product-category',
            ),
        ));
    }

    /**
     * Custom admin columns
     */
    public static function admin_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['product_type'] = 'Тип';
        $new_columns['product_price'] = 'Цена';
        $new_columns['product_term'] = 'Период';
        $new_columns['taxonomy-' . self::TAXONOMY_CATEGORY] = 'Категория';
        $new_columns['product_sync'] = 'Последний sync';
        $new_columns['date'] = $columns['date'];

        return $new_columns;
    }

    /**
     * Custom admin column content
     */
    public static function admin_column_content($column, $post_id) {
        switch ($column) {
            case 'product_type':
                $type = get_post_meta($post_id, '_startreg_product_type', true);
                echo esc_html($type ?: '—');
                break;

            case 'product_price':
                $price = get_post_meta($post_id, '_startreg_price', true);
                $sale_price = get_post_meta($post_id, '_startreg_sale_price', true);
                if ($sale_price) {
                    echo '<del>' . esc_html(number_format($price, 2)) . ' ₽</del> ';
                    echo '<strong>' . esc_html(number_format($sale_price, 2)) . ' ₽</strong>';
                } elseif ($price) {
                    echo esc_html(number_format($price, 2)) . ' ₽';
                } else {
                    echo '—';
                }
                break;

            case 'product_term':
                $term = get_post_meta($post_id, '_startreg_term', true);
                echo esc_html($term ?: '—');
                break;

            case 'product_sync':
                $sync = get_post_meta($post_id, '_startreg_last_sync', true);
                echo $sync ? esc_html(date_i18n('d.m.Y H:i', strtotime($sync))) : 'Не синхр.';
                break;
        }
    }

    /**
     * Get all product meta fields
     */
    public static function get_meta_fields() {
        return array(
            '_startreg_product_key',     // ResellerClub product key (e.g., "domorder", "hosting")
            '_startreg_product_type',    // Type: domain, hosting, ssl, email, sitebuilder, etc.
            '_startreg_price',           // Regular price
            '_startreg_sale_price',      // Sale/promo price
            '_startreg_term',            // Billing period (e.g., "1 year", "monthly")
            '_startreg_plan_id',         // ResellerClub plan ID
            '_startreg_features',        // JSON-encoded features list
            '_startreg_order_url',       // URL for ordering (ResellerClub storefront)
            '_startreg_last_sync',       // Last sync timestamp
            '_startreg_imported',        // Flag: imported from API
            '_startreg_api_data',        // Raw API response (JSON)
        );
    }
}
