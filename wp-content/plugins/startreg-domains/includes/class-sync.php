<?php
/**
 * Product Sync — automatic price synchronization
 *
 * Based on GoDaddy wp-reseller-store sync pattern.
 * Checks on page load if sync interval has elapsed, then updates prices.
 */

if (!defined('ABSPATH')) {
    exit;
}

class StarReg_Sync {

    /**
     * Default sync interval: 4 hours
     */
    const DEFAULT_TTL = 14400;

    /**
     * Retry interval on failure: 2 minutes
     */
    const RETRY_TTL = 120;

    /**
     * Initialize
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'maybe_sync'), 20);
    }

    /**
     * Check if sync is needed and run it
     */
    public static function maybe_sync() {
        // Don't sync on AJAX or REST requests
        if (wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        $next_sync = get_option('startreg_next_sync', 0);

        if (time() < $next_sync) {
            return;
        }

        self::sync();
    }

    /**
     * Run sync
     */
    public static function sync() {
        $importer = new StarReg_Import();
        $result = $importer->import_all();

        if ($result['success']) {
            $ttl = get_option('startreg_sync_ttl', self::DEFAULT_TTL);
            update_option('startreg_next_sync', time() + $ttl);
            update_option('startreg_last_sync', current_time('mysql'));
            update_option('startreg_last_sync_result', array(
                'success'  => true,
                'imported' => $result['imported'],
                'updated'  => $result['updated'],
                'time'     => current_time('mysql'),
            ));
        } else {
            // Retry sooner on failure
            update_option('startreg_next_sync', time() + self::RETRY_TTL);
            update_option('startreg_last_sync_result', array(
                'success' => false,
                'error'   => $result['error'] ?? 'Unknown error',
                'time'    => current_time('mysql'),
            ));
        }

        return $result;
    }

    /**
     * Force sync now (for admin button)
     */
    public static function force_sync() {
        delete_option('startreg_next_sync');
        return self::sync();
    }

    /**
     * Get sync status info
     */
    public static function get_status() {
        return array(
            'last_sync'   => get_option('startreg_last_sync', 'Никогда'),
            'next_sync'   => get_option('startreg_next_sync', 0),
            'sync_ttl'    => get_option('startreg_sync_ttl', self::DEFAULT_TTL),
            'last_result' => get_option('startreg_last_sync_result', array()),
        );
    }
}
