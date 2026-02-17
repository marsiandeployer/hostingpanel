<?php
/**
 * Admin Panel
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add admin menu
 */
function startreg_add_admin_menu() {
    add_menu_page(
        'StarReg Domains',
        'StarReg',
        'manage_options',
        'startreg-domains',
        'startreg_admin_page',
        'dashicons-admin-site',
        30
    );

    add_submenu_page(
        'startreg-domains',
        'Настройки',
        'Настройки',
        'manage_options',
        'startreg-settings',
        'startreg_settings_page'
    );

    add_submenu_page(
        'startreg-domains',
        'Доменные зоны',
        'Доменные зоны',
        'manage_options',
        'startreg-zones',
        'startreg_zones_page'
    );
}
add_action('admin_menu', 'startreg_add_admin_menu');

/**
 * Main admin page
 */
function startreg_admin_page() {
    ?>
    <div class="wrap">
        <h1>StarReg Domains</h1>
        <div class="startreg-admin-dashboard">
            <h2>Панель управления доменами</h2>
            <p>Добро пожаловать в панель управления StarReg Domains.</p>

            <div class="startreg-quick-stats">
                <div class="startreg-stat-card">
                    <h3>Настройки API</h3>
                    <p>Настройте ResellerClub API ключи</p>
                    <a href="?page=startreg-settings" class="button button-primary">Настройки</a>
                </div>

                <div class="startreg-stat-card">
                    <h3>Доменные зоны</h3>
                    <p>Управление доменными зонами и ценами</p>
                    <a href="?page=startreg-zones" class="button button-primary">Зоны</a>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Zones management page
 */
function startreg_zones_page() {
    global $wpdb;

    // Handle sync
    if (isset($_POST['sync_zones'])) {
        check_admin_referer('startreg_sync_zones');

        $api = new StarReg_ResellerClub_API();
        $result = $api->sync_domain_zones();

        if ($result['success']) {
            echo '<div class="notice notice-success"><p>Синхронизировано зон: ' . $result['synced'] . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>Ошибка синхронизации</p></div>';
        }
    }

    // Get zones
    $table_name = $wpdb->prefix . 'startreg_domain_zones';
    $zones = $wpdb->get_results("SELECT * FROM $table_name ORDER BY category, tld", ARRAY_A);

    ?>
    <div class="wrap">
        <h1>Доменные зоны</h1>

        <form method="post">
            <?php wp_nonce_field('startreg_sync_zones'); ?>
            <p>
                <button type="submit" name="sync_zones" class="button button-primary">
                    Синхронизировать с ResellerClub
                </button>
            </p>
        </form>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>TLD</th>
                    <th>Категория</th>
                    <th>Регистрация</th>
                    <th>Продление</th>
                    <th>Трансфер</th>
                    <th>Активен</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($zones as $zone): ?>
                    <tr>
                        <td>.<?php echo esc_html($zone['tld']); ?></td>
                        <td><?php echo esc_html($zone['category']); ?></td>
                        <td><?php echo number_format($zone['price_registration'], 2); ?> ₽</td>
                        <td><?php echo number_format($zone['price_renewal'], 2); ?> ₽</td>
                        <td><?php echo number_format($zone['price_transfer'], 2); ?> ₽</td>
                        <td><?php echo $zone['active'] ? '✓' : '✗'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
