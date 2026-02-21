<?php
/**
 * Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register settings
 */
function startreg_register_settings() {
    register_setting('startreg_settings', 'startreg_api_key');
    register_setting('startreg_settings', 'startreg_reseller_id');
    register_setting('startreg_settings', 'startreg_cache_duration');
    register_setting('startreg_settings', 'startreg_test_mode');
    register_setting('startreg_settings', 'startreg_sync_ttl');
}
add_action('admin_init', 'startreg_register_settings');

/**
 * Settings page
 */
function startreg_settings_page() {
    if (isset($_POST['submit'])) {
        check_admin_referer('startreg_settings');

        update_option('startreg_api_key', sanitize_text_field($_POST['api_key']));
        update_option('startreg_reseller_id', sanitize_text_field($_POST['reseller_id']));
        update_option('startreg_cache_duration', intval($_POST['cache_duration']));
        update_option('startreg_test_mode', isset($_POST['test_mode']) ? 1 : 0);
        update_option('startreg_sync_ttl', intval($_POST['sync_ttl']));

        echo '<div class="notice notice-success"><p>Настройки сохранены</p></div>';
    }

    $api_key = get_option('startreg_api_key', '');
    $reseller_id = get_option('startreg_reseller_id', '');
    $cache_duration = get_option('startreg_cache_duration', 300);
    $test_mode = get_option('startreg_test_mode', 0);
    $sync_ttl = get_option('startreg_sync_ttl', 14400);
    ?>
    <div class="wrap">
        <h1>Настройки StarReg Domains</h1>

        <form method="post">
            <?php wp_nonce_field('startreg_settings'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="api_key">ResellerClub API Key</label>
                    </th>
                    <td>
                        <input type="text"
                               name="api_key"
                               id="api_key"
                               value="<?php echo esc_attr($api_key); ?>"
                               class="regular-text"
                               placeholder="Введите API ключ">
                        <p class="description">
                            Получите API ключ в панели управления ResellerClub
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="reseller_id">Reseller ID</label>
                    </th>
                    <td>
                        <input type="text"
                               name="reseller_id"
                               id="reseller_id"
                               value="<?php echo esc_attr($reseller_id); ?>"
                               class="regular-text"
                               placeholder="Введите Reseller ID">
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="cache_duration">Кэширование (секунды)</label>
                    </th>
                    <td>
                        <input type="number"
                               name="cache_duration"
                               id="cache_duration"
                               value="<?php echo esc_attr($cache_duration); ?>"
                               class="small-text">
                        <p class="description">
                            Время кэширования результатов проверки доменов (рекомендуется 300 секунд)
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="sync_ttl">Интервал автосинхронизации (секунды)</label>
                    </th>
                    <td>
                        <input type="number"
                               name="sync_ttl"
                               id="sync_ttl"
                               value="<?php echo esc_attr($sync_ttl); ?>"
                               class="small-text">
                        <p class="description">
                            Интервал автоматической синхронизации каталога продуктов (по умолчанию 14400 = 4 часа)
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="test_mode">Тестовый режим</label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox"
                                   name="test_mode"
                                   id="test_mode"
                                   value="1"
                                   <?php checked($test_mode, 1); ?>>
                            Использовать тестовый API (test.httpapi.com)
                        </label>
                        <p class="description">
                            Включите для тестирования. Используйте креды Demo-аккаунта ResellerClub.
                        </p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" name="submit" class="button button-primary">
                    Сохранить настройки
                </button>
            </p>
        </form>

        <hr>

        <h2>Инструкции</h2>
        <ol>
            <li>Зарегистрируйтесь на ResellerClub</li>
            <li>Получите API ключ и Reseller ID</li>
            <li>Введите их в форму выше</li>
            <li>Перейдите в раздел "Доменные зоны" и нажмите "Синхронизировать"</li>
            <li>Используйте шорткод <code>[startreg_domain_search]</code> на страницах сайта</li>
        </ol>
    </div>
    <?php
}
