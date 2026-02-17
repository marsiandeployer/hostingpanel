<?php
/**
 * Shortcodes for domain search
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Domain search shortcode
 * Usage: [startreg_domain_search]
 */
function startreg_domain_search_shortcode($atts) {
    $atts = shortcode_atts(array(
        'placeholder' => 'Введите доменное имя...',
        'button_text' => 'Проверить',
    ), $atts);

    ob_start();
    ?>
    <div class="startreg-domain-search">
        <form class="startreg-search-form" id="startreg-search-form">
            <div class="startreg-search-input-wrapper">
                <input
                    type="text"
                    name="domain"
                    id="startreg-domain-input"
                    class="startreg-domain-input"
                    placeholder="<?php echo esc_attr($atts['placeholder']); ?>"
                    required
                />
                <button type="submit" class="startreg-search-button">
                    <?php echo esc_html($atts['button_text']); ?>
                </button>
            </div>
        </form>

        <div id="startreg-search-results" class="startreg-search-results"></div>
        <div id="startreg-suggestions" class="startreg-suggestions"></div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('startreg_domain_search', 'startreg_domain_search_shortcode');

/**
 * Domain zone page shortcode
 * Usage: [startreg_domain_zone zone="com"]
 */
function startreg_domain_zone_shortcode($atts) {
    $atts = shortcode_atts(array(
        'zone' => 'com',
    ), $atts);

    $tld = sanitize_text_field($atts['zone']);

    // Get zone info from database
    global $wpdb;
    $table_name = $wpdb->prefix . 'startreg_domain_zones';

    $zone_data = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM $table_name WHERE tld = %s", $tld),
        ARRAY_A
    );

    if (!$zone_data) {
        return '<p>Доменная зона не найдена</p>';
    }

    ob_start();
    ?>
    <div class="startreg-zone-page">
        <div class="startreg-zone-header">
            <h2 class="startreg-zone-title">.<?php echo esc_html($tld); ?></h2>
            <div class="startreg-zone-price">
                <span class="startreg-price-label">Регистрация:</span>
                <span class="startreg-price-value">
                    <?php echo number_format($zone_data['price_registration'], 0, ',', ' '); ?> ₽
                </span>
                <span class="startreg-price-period">/год</span>
            </div>
        </div>

        <div class="startreg-zone-info">
            <p class="startreg-zone-category">
                Категория: <?php echo esc_html($zone_data['category']); ?>
            </p>
        </div>

        <?php echo do_shortcode('[startreg_domain_search]'); ?>

        <div class="startreg-zone-features">
            <h3>Преимущества .<?php echo esc_html($tld); ?></h3>
            <ul>
                <li>Мгновенная регистрация</li>
                <li>Бесплатное управление DNS</li>
                <li>Защита WHOIS</li>
                <li>Круглосуточная поддержка</li>
            </ul>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('startreg_domain_zone', 'startreg_domain_zone_shortcode');

/**
 * Popular domains shortcode
 * Usage: [startreg_popular_domains limit="10"]
 */
function startreg_popular_domains_shortcode($atts) {
    $atts = shortcode_atts(array(
        'limit' => 10,
        'category' => '',
    ), $atts);

    global $wpdb;
    $table_name = $wpdb->prefix . 'startreg_domain_zones';

    $query = "SELECT * FROM $table_name WHERE active = 1";

    if (!empty($atts['category'])) {
        $query .= $wpdb->prepare(" AND category = %s", $atts['category']);
    }

    $query .= " ORDER BY price_registration ASC LIMIT " . intval($atts['limit']);

    $zones = $wpdb->get_results($query, ARRAY_A);

    if (empty($zones)) {
        return '<p>Доменные зоны не найдены</p>';
    }

    ob_start();
    ?>
    <div class="startreg-popular-domains">
        <div class="startreg-domains-grid">
            <?php foreach ($zones as $zone): ?>
                <div class="startreg-domain-card">
                    <div class="startreg-domain-tld">.<?php echo esc_html($zone['tld']); ?></div>
                    <div class="startreg-domain-price">
                        <?php echo number_format($zone['price_registration'], 0, ',', ' '); ?> ₽
                    </div>
                    <div class="startreg-domain-category">
                        <?php echo esc_html($zone['category']); ?>
                    </div>
                    <a href="/domains/<?php echo esc_attr($zone['tld']); ?>" class="startreg-domain-link">
                        Подробнее
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('startreg_popular_domains', 'startreg_popular_domains_shortcode');

/**
 * Domain categories shortcode
 * Usage: [startreg_domain_categories]
 */
function startreg_domain_categories_shortcode($atts) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'startreg_domain_zones';

    $categories = $wpdb->get_results(
        "SELECT DISTINCT category, COUNT(*) as count
         FROM $table_name
         WHERE active = 1
         GROUP BY category
         ORDER BY category",
        ARRAY_A
    );

    if (empty($categories)) {
        return '<p>Категории не найдены</p>';
    }

    ob_start();
    ?>
    <div class="startreg-categories">
        <div class="startreg-categories-grid">
            <?php foreach ($categories as $cat): ?>
                <div class="startreg-category-card">
                    <h3 class="startreg-category-title">
                        <?php echo esc_html(ucfirst($cat['category'])); ?>
                    </h3>
                    <p class="startreg-category-count">
                        <?php echo intval($cat['count']); ?> доменов
                    </p>
                    <a href="/domains/?category=<?php echo esc_attr($cat['category']); ?>" class="startreg-category-link">
                        Смотреть все
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('startreg_domain_categories', 'startreg_domain_categories_shortcode');
