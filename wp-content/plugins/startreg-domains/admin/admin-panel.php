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

    add_submenu_page(
        'startreg-domains',
        'Импорт продуктов',
        'Импорт продуктов',
        'manage_options',
        'startreg-import',
        'startreg_import_page'
    );
}
add_action('admin_menu', 'startreg_add_admin_menu');

/**
 * Main admin page
 */
function startreg_admin_page() {
    // Count products
    $product_count = wp_count_posts(StarReg_Post_Type::SLUG);
    $published = isset($product_count->publish) ? $product_count->publish : 0;

    // Sync status
    $sync_status = StarReg_Sync::get_status();

    // API status
    $api_key = get_option('startreg_api_key', '');
    $reseller_id = get_option('startreg_reseller_id', '');
    $api_configured = !empty($api_key) && !empty($reseller_id);
    ?>
    <div class="wrap">
        <h1>StarReg — Реселлер-магазин</h1>
        <div class="startreg-admin-dashboard">
            <p>Управление продуктами ResellerClub: домены, хостинг, SSL, email и другое.</p>

            <div class="startreg-quick-stats">
                <div class="startreg-stat-card">
                    <h3>API <?php echo $api_configured ? '<span style="color:green">Настроен</span>' : '<span style="color:red">Не настроен</span>'; ?></h3>
                    <p>ResellerClub API ключи</p>
                    <a href="?page=startreg-settings" class="button button-primary">Настройки</a>
                </div>

                <div class="startreg-stat-card">
                    <h3>Продукты: <?php echo intval($published); ?></h3>
                    <p>Импортировано из каталога</p>
                    <a href="?page=startreg-import" class="button button-primary">Импорт</a>
                </div>

                <div class="startreg-stat-card">
                    <h3>Доменные зоны</h3>
                    <p>Управление зонами и ценами</p>
                    <a href="?page=startreg-zones" class="button button-primary">Зоны</a>
                </div>

                <div class="startreg-stat-card">
                    <h3>Синхронизация</h3>
                    <p>Последняя: <?php echo esc_html($sync_status['last_sync']); ?></p>
                    <?php if (!empty($sync_status['last_result'])): ?>
                        <p>
                            <?php if (!empty($sync_status['last_result']['success'])): ?>
                                <span style="color:green">Успешно</span>
                                (<?php echo intval($sync_status['last_result']['imported'] ?? 0); ?> импорт.,
                                 <?php echo intval($sync_status['last_result']['updated'] ?? 0); ?> обновл.)
                            <?php else: ?>
                                <span style="color:red">Ошибка:</span>
                                <?php echo esc_html($sync_status['last_result']['error'] ?? ''); ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <hr>
            <h2>Шорткоды</h2>
            <table class="wp-list-table widefat fixed striped" style="max-width: 800px;">
                <thead>
                    <tr>
                        <th>Шорткод</th>
                        <th>Описание</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[startreg_domain_search]</code></td>
                        <td>Форма проверки доступности домена</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_products]</code></td>
                        <td>Каталог продуктов (параметры: category, type, columns, limit)</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_product id="123"]</code></td>
                        <td>Отдельная карточка продукта</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_pricing_table category="Хостинг"]</code></td>
                        <td>Таблица тарифов</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_popular_domains limit="10"]</code></td>
                        <td>Популярные доменные зоны</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_domain_zone zone="com"]</code></td>
                        <td>Страница доменной зоны</td>
                    </tr>
                    <tr>
                        <td><code>[startreg_domain_categories]</code></td>
                        <td>Категории доменных зон</td>
                    </tr>
                </tbody>
            </table>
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

/**
 * Product Import page
 */
function startreg_import_page() {
    $import_result = null;
    $test_result = null;
    $delete_result = null;
    $clear_cache_result = null;

    // Handle actions
    if (isset($_POST['startreg_action'])) {
        check_admin_referer('startreg_import_action');

        switch ($_POST['startreg_action']) {
            case 'import':
                $importer = new StarReg_Import();
                $import_result = $importer->import_all();
                break;

            case 'force_sync':
                $import_result = StarReg_Sync::force_sync();
                break;

            case 'test_api':
                $api = new StarReg_ResellerClub_API();
                $test_result = $api->test_connection();
                break;

            case 'delete_all':
                $importer = new StarReg_Import();
                $delete_result = $importer->delete_all_imported();
                break;

            case 'clear_cache':
                $api = new StarReg_ResellerClub_API();
                $clear_cache_result = $api->clear_cache();
                break;
        }
    }

    // Get current products
    $product_count = wp_count_posts(StarReg_Post_Type::SLUG);
    $published = isset($product_count->publish) ? $product_count->publish : 0;
    $sync_status = StarReg_Sync::get_status();
    ?>
    <div class="wrap">
        <h1>Импорт продуктов ResellerClub</h1>

        <?php if ($import_result): ?>
            <?php if (!empty($import_result['success'])): ?>
                <div class="notice notice-success">
                    <p>
                        Импорт завершён.
                        Импортировано: <strong><?php echo intval($import_result['imported'] ?? 0); ?></strong>,
                        обновлено: <strong><?php echo intval($import_result['updated'] ?? 0); ?></strong>.
                        <?php if (!empty($import_result['errors'])): ?>
                            <br>Ошибки: <?php echo esc_html(implode('; ', $import_result['errors'])); ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="notice notice-error">
                    <p>Ошибка импорта: <?php echo esc_html($import_result['error'] ?? 'Unknown'); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($test_result): ?>
            <div class="notice notice-<?php echo $test_result['success'] ? 'success' : 'error'; ?>">
                <p>
                    <?php echo esc_html($test_result['message']); ?>
                    (Reseller ID: <?php echo esc_html($test_result['reseller_id']); ?>,
                    URL: <?php echo esc_html($test_result['api_url']); ?>)
                </p>
            </div>
        <?php endif; ?>

        <?php if ($delete_result): ?>
            <div class="notice notice-warning">
                <p>Удалено продуктов: <strong><?php echo intval($delete_result['deleted']); ?></strong></p>
            </div>
        <?php endif; ?>

        <?php if ($clear_cache_result): ?>
            <div class="notice notice-success"><p>Кэш очищен</p></div>
        <?php endif; ?>

        <!-- Status -->
        <div class="card" style="max-width: 600px; margin-bottom: 20px;">
            <h2>Статус</h2>
            <table class="form-table">
                <tr>
                    <th>Продуктов в базе</th>
                    <td><strong><?php echo intval($published); ?></strong></td>
                </tr>
                <tr>
                    <th>Последняя синхронизация</th>
                    <td><?php echo esc_html($sync_status['last_sync']); ?></td>
                </tr>
                <tr>
                    <th>Интервал автосинхр.</th>
                    <td><?php echo intval($sync_status['sync_ttl']); ?> сек (<?php echo round($sync_status['sync_ttl'] / 3600, 1); ?> ч.)</td>
                </tr>
            </table>
        </div>

        <!-- Actions -->
        <div class="card" style="max-width: 600px; margin-bottom: 20px;">
            <h2>Действия</h2>

            <form method="post" style="margin-bottom: 10px;">
                <?php wp_nonce_field('startreg_import_action'); ?>
                <input type="hidden" name="startreg_action" value="test_api">
                <button type="submit" class="button">Тест API подключения</button>
            </form>

            <form method="post" style="margin-bottom: 10px;">
                <?php wp_nonce_field('startreg_import_action'); ?>
                <input type="hidden" name="startreg_action" value="import">
                <button type="submit" class="button button-primary">Импортировать продукты</button>
                <span class="description">Загружает каталог из ResellerClub и создает записи</span>
            </form>

            <form method="post" style="margin-bottom: 10px;">
                <?php wp_nonce_field('startreg_import_action'); ?>
                <input type="hidden" name="startreg_action" value="force_sync">
                <button type="submit" class="button">Принудительная синхронизация</button>
                <span class="description">Обновить цены всех продуктов</span>
            </form>

            <form method="post" style="margin-bottom: 10px;">
                <?php wp_nonce_field('startreg_import_action'); ?>
                <input type="hidden" name="startreg_action" value="clear_cache">
                <button type="submit" class="button">Очистить кэш API</button>
            </form>

            <hr>
            <form method="post" style="margin-bottom: 10px;" onsubmit="return confirm('Удалить ВСЕ импортированные продукты?');">
                <?php wp_nonce_field('startreg_import_action'); ?>
                <input type="hidden" name="startreg_action" value="delete_all">
                <button type="submit" class="button" style="color: #a00;">Удалить все импортированные продукты</button>
            </form>
        </div>

        <!-- Known Product Catalog -->
        <div class="card" style="max-width: 800px;">
            <h2>Каталог продуктов ResellerClub</h2>
            <p class="description">Эти продукты будут импортированы из API:</p>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Product Key</th>
                        <th>Название</th>
                        <th>Тип</th>
                        <th>Категория</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (StarReg_Import::get_product_catalog() as $key => $info): ?>
                        <tr>
                            <td><code><?php echo esc_html($key); ?></code></td>
                            <td><span class="dashicons <?php echo esc_attr($info['icon']); ?>"></span> <?php echo esc_html($info['title']); ?></td>
                            <td><?php echo esc_html($info['type']); ?></td>
                            <td><?php echo esc_html($info['category']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}
