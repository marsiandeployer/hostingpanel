<?php
/**
 * Plugin Name: StarReg Domain Registration
 * Plugin URI: https://startreg.com
 * Description: Domain registration system with ResellerClub API integration
 * Version: 1.0.0
 * Author: StarReg Team
 * Author URI: https://startreg.com
 * License: GPL v2 or later
 * Text Domain: startreg-domains
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('STARTREG_VERSION', '1.0.0');
define('STARTREG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('STARTREG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('STARTREG_PLUGIN_FILE', __FILE__);

// Load environment variables (if available)
$env_file = __DIR__ . '/../../../.env.php';
if (file_exists($env_file)) {
    require_once $env_file;
}

/**
 * Main plugin class
 */
class StarReg_Domains {

    private static $instance = null;

    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        // Core classes
        require_once STARTREG_PLUGIN_DIR . 'includes/class-resellerclub-api.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-domain-checker.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-woocommerce-integration.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-post-type.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-import.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-sync.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-billing.php';
        require_once STARTREG_PLUGIN_DIR . 'includes/class-client-area.php';

        // Admin classes
        if (is_admin()) {
            require_once STARTREG_PLUGIN_DIR . 'admin/admin-panel.php';
            require_once STARTREG_PLUGIN_DIR . 'admin/settings-page.php';
        }

        // Public classes
        require_once STARTREG_PLUGIN_DIR . 'public/shortcodes.php';
        require_once STARTREG_PLUGIN_DIR . 'public/shortcodes-products.php';
        require_once STARTREG_PLUGIN_DIR . 'public/ajax-handlers.php';
    }

    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        // Activation/Deactivation
        register_activation_hook(STARTREG_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(STARTREG_PLUGIN_FILE, array($this, 'deactivate'));

        // Register CPT and taxonomy
        StarReg_Post_Type::init();

        // Auto-sync products
        StarReg_Sync::init();
        StarReg_Client_Area::init();

        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Check WooCommerce dependency
        add_action('admin_notices', array($this, 'check_woocommerce'));
    }

    /**
     * Plugin activation
     */
    public function activate() {
        global $wpdb;

        // Create custom table for domain zones
        $table_name = $wpdb->prefix . 'startreg_domain_zones';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tld varchar(20) NOT NULL,
            price_registration decimal(10,2) DEFAULT 0.00,
            price_renewal decimal(10,2) DEFAULT 0.00,
            price_transfer decimal(10,2) DEFAULT 0.00,
            category varchar(50) DEFAULT 'general',
            active tinyint(1) DEFAULT 1,
            last_sync datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY tld (tld)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Set default options
        add_option('startreg_api_key', '');
        add_option('startreg_reseller_id', '');
        add_option('startreg_cache_duration', 300);
        StarReg_Billing::install_tables(); // 5 minutes

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        // CSS
        wp_enqueue_style('startreg-clientarea', STARTREG_PLUGIN_URL . 'assets/css/clientarea.css', array(), STARTREG_VERSION);

        wp_enqueue_style(
            'startreg-public',
            STARTREG_PLUGIN_URL . 'assets/css/public.css',
            array(),
            STARTREG_VERSION
        );

        // JS
        wp_enqueue_script(
            'startreg-domain-checker',
            STARTREG_PLUGIN_URL . 'assets/js/domain-checker.js',
            array('jquery'),
            STARTREG_VERSION,
            true
        );

        // Localize script
        wp_localize_script('startreg-domain-checker', 'startreg_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('startreg_domain_check'),
        ));
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on plugin pages
        if (strpos($hook, 'startreg') === false) {
            return;
        }

        wp_enqueue_style(
            'startreg-admin',
            STARTREG_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            STARTREG_VERSION
        );
    }

    /**
     * Check if WooCommerce is active
     */
    public function check_woocommerce() {
        if (!class_exists('WooCommerce')) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>StarReg Domains:</strong> Требуется установка и активация плагина WooCommerce.';
            echo '</p></div>';
        }
    }
}

/**
 * Initialize plugin
 */
function startreg_domains_init() {
    return StarReg_Domains::get_instance();
}

// Start the plugin
startreg_domains_init();
