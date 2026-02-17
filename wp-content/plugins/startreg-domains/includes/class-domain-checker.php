<?php
/**
 * Domain Checker Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_Domain_Checker {

    private $api;

    /**
     * Constructor
     */
    public function __construct() {
        $this->api = new StarReg_ResellerClub_API();
    }

    /**
     * Check domain availability
     */
    public function check($domain) {
        // Validate domain
        if (!$this->validate_domain($domain)) {
            return array(
                'success' => false,
                'error' => 'Неверный формат доменного имени',
            );
        }

        // Check via API
        return $this->api->check_domain_availability($domain);
    }

    /**
     * Validate domain format
     */
    private function validate_domain($domain) {
        // Remove http/https
        $domain = preg_replace('#^https?://#', '', $domain);

        // Check format
        $pattern = '/^[a-zA-Z0-9]([a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z]{2,})+$/';
        return preg_match($pattern, $domain);
    }

    /**
     * Get domain suggestions
     */
    public function get_suggestions($domain, $limit = 10) {
        $parts = $this->parse_domain($domain);
        if (!$parts) {
            return array();
        }

        $suggestions = array();

        // Popular TLDs
        $popular_tlds = array('com', 'net', 'org', 'ru', 'online', 'store', 'tech', 'io');

        foreach ($popular_tlds as $tld) {
            if (count($suggestions) >= $limit) {
                break;
            }

            $suggested_domain = $parts['sld'] . '.' . $tld;

            // Skip if same as original
            if ($suggested_domain === $domain) {
                continue;
            }

            $result = $this->api->check_domain_availability($suggested_domain);
            if ($result['success'] && $result['available']) {
                $suggestions[] = array(
                    'domain' => $suggested_domain,
                    'tld' => $tld,
                    'price' => isset($result['price']) ? $result['price'] : null,
                );
            }
        }

        return $suggestions;
    }

    /**
     * Parse domain
     */
    private function parse_domain($domain) {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);

        $last_dot = strrpos($domain, '.');
        if ($last_dot === false) {
            return false;
        }

        return array(
            'sld' => substr($domain, 0, $last_dot),
            'tld' => substr($domain, $last_dot + 1),
        );
    }
}
