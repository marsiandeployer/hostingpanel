<?php
/**
 * WooCommerce Integration
 *
 * Handles automatic domain registration after successful payment
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_WooCommerce_Integration {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('woocommerce_order_status_completed', array($this, 'process_order'), 10, 1);
        add_action('woocommerce_thankyou', array($this, 'add_domain_instructions'), 10, 1);
    }

    /**
     * Process completed order
     */
    public function process_order($order_id) {
        $order = wc_get_order($order_id);

        if (!$order) {
            return;
        }

        // Check if already processed
        if ($order->get_meta('_startreg_processed')) {
            return;
        }

        // Process each item
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $domain = get_post_meta($product_id, '_startreg_domain', true);

            if ($domain) {
                $this->register_domain($domain, $order);
            }
        }

        // Mark as processed
        $order->update_meta_data('_startreg_processed', true);
        $order->save();
    }

    /**
     * Register domain via API
     */
    private function register_domain($domain, $order) {
        // TODO: Implement actual domain registration
        // For now, just log it

        $order->add_order_note(
            sprintf('Домен %s готов к регистрации', $domain)
        );

        // Store domain info
        $order->update_meta_data('_startreg_domain', $domain);
        $order->save();
    }

    /**
     * Add domain instructions to thank you page
     */
    public function add_domain_instructions($order_id) {
        $order = wc_get_order($order_id);

        if (!$order) {
            return;
        }

        $domain = $order->get_meta('_startreg_domain');

        if ($domain) {
            echo '<div class="woocommerce-order-overview woocommerce-thankyou-order-details">';
            echo '<h2>Ваш домен</h2>';
            echo '<p>Домен <strong>' . esc_html($domain) . '</strong> будет зарегистрирован в течение 24 часов.</p>';
            echo '<p>Вы получите уведомление на email после завершения регистрации.</p>';
            echo '</div>';
        }
    }
}

// Initialize
new StarReg_WooCommerce_Integration();
