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

        echo '<div class="notice notice-success"><p>Настройки сохранены</p></div>';
    }

    $api_key = get_option('startreg_api_key', '');
    $reseller_id = get_option('startreg_reseller_id', '');
    $cache_duration = get_option('startreg_cache_duration', 300);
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
