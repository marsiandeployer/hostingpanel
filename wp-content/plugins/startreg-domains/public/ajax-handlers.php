<?php
/**
 * AJAX Handlers
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check domain availability (AJAX)
 */
function startreg_ajax_check_domain() {
    // Check nonce
    check_ajax_referer('startreg_domain_check', 'nonce');

    // Get domain
    $domain = isset($_POST['domain']) ? sanitize_text_field($_POST['domain']) : '';

    if (empty($domain)) {
        wp_send_json_error(array(
            'message' => 'Введите доменное имя',
        ));
    }

    // Check domain
    $checker = new StarReg_Domain_Checker();
    $result = $checker->check($domain);

    if (!$result['success']) {
        wp_send_json_error(array(
            'message' => isset($result['error']) ? $result['error'] : 'Ошибка проверки домена',
        ));
    }

    // Get suggestions if domain is not available
    $suggestions = array();
    if (!$result['available']) {
        $suggestions = $checker->get_suggestions($domain, 5);
    }

    wp_send_json_success(array(
        'available' => $result['available'],
        'domain' => $result['domain'],
        'price' => isset($result['price']) ? $result['price'] : null,
        'suggestions' => $suggestions,
    ));
}
add_action('wp_ajax_startreg_check_domain', 'startreg_ajax_check_domain');
add_action('wp_ajax_nopriv_startreg_check_domain', 'startreg_ajax_check_domain');

/**
 * Add domain to cart (AJAX)
 */
function startreg_ajax_add_to_cart() {
    // Check nonce
    check_ajax_referer('startreg_domain_check', 'nonce');

    // Check WooCommerce
    if (!class_exists('WooCommerce')) {
        wp_send_json_error(array(
            'message' => 'WooCommerce не установлен',
        ));
    }

    // Get domain
    $domain = isset($_POST['domain']) ? sanitize_text_field($_POST['domain']) : '';
    $tld = isset($_POST['tld']) ? sanitize_text_field($_POST['tld']) : '';

    if (empty($domain)) {
        wp_send_json_error(array(
            'message' => 'Введите доменное имя',
        ));
    }

    // Create or get domain product
    $product_id = startreg_create_domain_product($domain, $tld);

    if (!$product_id) {
        wp_send_json_error(array(
            'message' => 'Ошибка создания товара',
        ));
    }

    // Add to cart
    WC()->cart->add_to_cart($product_id);

    wp_send_json_success(array(
        'message' => 'Домен добавлен в корзину',
        'cart_url' => wc_get_cart_url(),
        'product_id' => $product_id,
    ));
}
add_action('wp_ajax_startreg_add_to_cart', 'startreg_ajax_add_to_cart');
add_action('wp_ajax_nopriv_startreg_add_to_cart', 'startreg_ajax_add_to_cart');

/**
 * Create domain product
 */
function startreg_create_domain_product($domain, $tld) {
    // Check if product exists
    $existing = get_posts(array(
        'post_type' => 'product',
        'meta_key' => '_startreg_domain',
        'meta_value' => $domain,
        'posts_per_page' => 1,
    ));

    if (!empty($existing)) {
        return $existing[0]->ID;
    }

    // Get pricing
    $api = new StarReg_ResellerClub_API();
    $pricing = $api->get_domain_pricing($tld);

    $price = 999; // Default price
    if ($pricing['success'] && isset($pricing['data']['registration'])) {
        $price = $pricing['data']['registration'];
    }

    // Create product
    $product = new WC_Product_Simple();
    $product->set_name('Домен ' . $domain);
    $product->set_regular_price($price);
    $product->set_virtual(true);
    $product->set_sold_individually(true);
    $product->set_catalog_visibility('hidden');

    $product_id = $product->save();

    // Add meta
    update_post_meta($product_id, '_startreg_domain', $domain);
    update_post_meta($product_id, '_startreg_tld', $tld);
    update_post_meta($product_id, '_startreg_type', 'domain');

    return $product_id;
}

/**
 * Get domain zones (AJAX)
 */
function startreg_ajax_get_zones() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'startreg_domain_zones';

    $zones = $wpdb->get_results(
        "SELECT * FROM $table_name WHERE active = 1 ORDER BY category, tld",
        ARRAY_A
    );

    wp_send_json_success(array(
        'zones' => $zones,
    ));
}
add_action('wp_ajax_startreg_get_zones', 'startreg_ajax_get_zones');
add_action('wp_ajax_nopriv_startreg_get_zones', 'startreg_ajax_get_zones');
