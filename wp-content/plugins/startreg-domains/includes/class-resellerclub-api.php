<?php
/**
 * ResellerClub API Wrapper
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_ResellerClub_API {

    private $api_key;
    private $reseller_id;
    private $api_url = 'https://httpapi.com/api/';
    private $cache_duration = 300; // 5 minutes

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = defined('RESELLERCLUB_API_KEY') ? RESELLERCLUB_API_KEY : get_option('startreg_api_key');
        $this->reseller_id = defined('RESELLERCLUB_RESELLER_ID') ? RESELLERCLUB_RESELLER_ID : get_option('startreg_reseller_id');
        $this->cache_duration = get_option('startreg_cache_duration', 300);

        // Test mode uses test API URL
        $test_mode = get_option('startreg_test_mode', 0);
        if ($test_mode) {
            $this->api_url = 'https://test.httpapi.com/api/';
        }
    }

    /**
     * Make API request
     */
    private function make_request($endpoint, $params = array(), $method = 'GET') {
        // Add auth params
        $params['auth-userid'] = $this->reseller_id;
        $params['api-key'] = $this->api_key;

        $url = $this->api_url . $endpoint;

        if ($method === 'GET') {
            $url .= '?' . http_build_query($params);
        }

        $args = array(
            'method' => $method,
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
        );

        if ($method === 'POST') {
            $args['body'] = $params;
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error' => $response->get_error_message(),
            );
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        return array(
            'success' => true,
            'data' => $data,
        );
    }

    /**
     * Check domain availability
     */
    public function check_domain_availability($domain) {
        // Parse domain
        $parts = $this->parse_domain($domain);
        if (!$parts) {
            return array(
                'success' => false,
                'error' => 'Invalid domain format',
            );
        }

        // Check cache
        $cache_key = 'startreg_domain_' . md5($domain);
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        // Make API request
        $result = $this->make_request('domains/available.json', array(
            'domain-name' => $parts['sld'],
            'tlds' => $parts['tld'],
        ));

        if (!$result['success']) {
            return $result;
        }

        // Parse response
        $available = isset($result['data'][$domain]) && $result['data'][$domain]['status'] === 'available';

        $response = array(
            'success' => true,
            'available' => $available,
            'domain' => $domain,
            'sld' => $parts['sld'],
            'tld' => $parts['tld'],
        );

        // Get pricing if available
        if ($available) {
            $pricing = $this->get_domain_pricing($parts['tld']);
            if ($pricing['success']) {
                $response['price'] = $pricing['data'];
            }
        }

        // Cache result
        set_transient($cache_key, $response, $this->cache_duration);

        return $response;
    }

    /**
     * Get domain pricing
     */
    public function get_domain_pricing($tld) {
        // Check cache
        $cache_key = 'startreg_pricing_' . $tld;
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        // Make API request
        $result = $this->make_request('products/customer-price.json', array(
            'product-key' => 'domains',
            'tld' => $tld,
        ));

        if (!$result['success']) {
            return $result;
        }

        $data = $result['data'];
        $pricing = array(
            'registration' => isset($data['addnewdomain']['1']) ? floatval($data['addnewdomain']['1']) : 0,
            'renewal' => isset($data['renewdomain']['1']) ? floatval($data['renewdomain']['1']) : 0,
            'transfer' => isset($data['transferdomain']['1']) ? floatval($data['transferdomain']['1']) : 0,
            'currency' => 'RUB',
        );

        $response = array(
            'success' => true,
            'data' => $pricing,
        );

        // Cache for 1 day
        set_transient($cache_key, $response, DAY_IN_SECONDS);

        return $response;
    }

    /**
     * Register domain
     */
    public function register_domain($domain, $customer_id, $contacts, $years = 1) {
        $parts = $this->parse_domain($domain);
        if (!$parts) {
            return array(
                'success' => false,
                'error' => 'Invalid domain format',
            );
        }

        $params = array(
            'domain-name' => $parts['sld'],
            'tld' => $parts['tld'],
            'years' => $years,
            'customer-id' => $customer_id,
            'reg-contact-id' => $contacts['registrant'],
            'admin-contact-id' => $contacts['admin'],
            'tech-contact-id' => $contacts['tech'],
            'billing-contact-id' => $contacts['billing'],
            'ns' => array('ns1.example.com', 'ns2.example.com'), // TODO: Configure nameservers
            'invoice-option' => 'NoInvoice',
        );

        return $this->make_request('domains/register.json', $params, 'POST');
    }

    /**
     * Get all available TLDs
     */
    public function get_all_tlds() {
        // Check cache
        $cache_key = 'startreg_all_tlds';
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        // Make API request
        $result = $this->make_request('products/category-keys-mapping.json', array(
            'product-key' => 'domains',
        ));

        if (!$result['success']) {
            return $result;
        }

        // Cache for 1 week
        set_transient($cache_key, $result, WEEK_IN_SECONDS);

        return $result;
    }

    /**
     * Parse domain into SLD and TLD
     */
    private function parse_domain($domain) {
        $domain = strtolower(trim($domain));

        // Remove http/https
        $domain = preg_replace('#^https?://#', '', $domain);

        // Get last dot position
        $last_dot = strrpos($domain, '.');
        if ($last_dot === false) {
            return false;
        }

        $sld = substr($domain, 0, $last_dot);
        $tld = substr($domain, $last_dot + 1);

        // Validate
        if (empty($sld) || empty($tld)) {
            return false;
        }

        return array(
            'sld' => $sld,
            'tld' => $tld,
        );
    }

    /**
     * Get customer pricing for all product categories
     */
    public function get_customer_pricing() {
        $cache_key = 'startreg_customer_pricing';
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $result = $this->make_request('products/customer-price.json');

        if (!$result['success']) {
            return $result;
        }

        $response = array(
            'success' => true,
            'data' => $result['data'],
        );

        // Cache for 4 hours
        set_transient($cache_key, $response, 4 * HOUR_IN_SECONDS);

        return $response;
    }

    /**
     * Get reseller pricing
     */
    public function get_reseller_pricing() {
        $cache_key = 'startreg_reseller_pricing';
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $result = $this->make_request('products/reseller-price.json');

        if (!$result['success']) {
            return $result;
        }

        $response = array(
            'success' => true,
            'data' => $result['data'],
        );

        set_transient($cache_key, $response, 4 * HOUR_IN_SECONDS);

        return $response;
    }

    /**
     * Get promo pricing
     */
    public function get_promo_pricing() {
        $cache_key = 'startreg_promo_pricing';
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $result = $this->make_request('products/promo-price.json');

        if (!$result['success']) {
            return $result;
        }

        $response = array(
            'success' => true,
            'data' => $result['data'],
        );

        set_transient($cache_key, $response, 4 * HOUR_IN_SECONDS);

        return $response;
    }

    /**
     * Get product category keys mapping
     * Returns mapping of product categories to their keys
     */
    public function get_category_keys_mapping() {
        $cache_key = 'startreg_category_mapping';
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $result = $this->make_request('products/category-keys-mapping.json');

        if (!$result['success']) {
            return $result;
        }

        $response = array(
            'success' => true,
            'data' => $result['data'],
        );

        set_transient($cache_key, $response, WEEK_IN_SECONDS);

        return $response;
    }

    /**
     * Get plan details for a specific product
     */
    public function get_plan_details($product_key) {
        $cache_key = 'startreg_plan_' . md5($product_key);
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }

        $result = $this->make_request('products/details.json', array(
            'product-key' => $product_key,
        ));

        if (!$result['success']) {
            return $result;
        }

        $response = array(
            'success' => true,
            'data' => $result['data'],
        );

        set_transient($cache_key, $response, DAY_IN_SECONDS);

        return $response;
    }

    /**
     * Clear all cached data
     */
    public function clear_cache() {
        global $wpdb;

        $wpdb->query(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_startreg_%' OR option_name LIKE '_transient_timeout_startreg_%'"
        );

        return array('success' => true);
    }

    /**
     * Test API connection
     */
    public function test_connection() {
        $result = $this->make_request('products/customer-price.json');

        return array(
            'success' => $result['success'],
            'message' => $result['success'] ? 'Подключение успешно' : ($result['error'] ?? 'Ошибка подключения'),
            'reseller_id' => $this->reseller_id,
            'api_url' => $this->api_url,
        );
    }

    /**
     * Sync domain zones to database
     */
    public function sync_domain_zones() {
        global $wpdb;

        $result = $this->get_all_tlds();
        if (!$result['success']) {
            return $result;
        }

        $table_name = $wpdb->prefix . 'startreg_domain_zones';
        $synced = 0;

        foreach ($result['data'] as $category => $tlds) {
            foreach ($tlds as $tld) {
                // Get pricing
                $pricing = $this->get_domain_pricing($tld);
                if (!$pricing['success']) {
                    continue;
                }

                $price_data = $pricing['data'];

                // Insert or update
                $wpdb->replace(
                    $table_name,
                    array(
                        'tld' => $tld,
                        'price_registration' => $price_data['registration'],
                        'price_renewal' => $price_data['renewal'],
                        'price_transfer' => $price_data['transfer'],
                        'category' => $category,
                        'active' => 1,
                        'last_sync' => current_time('mysql'),
                    ),
                    array('%s', '%f', '%f', '%f', '%s', '%d', '%s')
                );

                $synced++;
            }
        }

        return array(
            'success' => true,
            'synced' => $synced,
        );
    }
}
