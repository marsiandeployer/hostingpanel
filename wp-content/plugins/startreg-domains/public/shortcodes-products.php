<?php
/**
 * Product Display Shortcodes
 *
 * Shortcodes for displaying reseller products on frontend pages.
 * Based on GoDaddy wp-reseller-store widget/shortcode pattern.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Product card shortcode
 * Usage: [startreg_product id="123"] or [startreg_product type="hosting"]
 */
function startreg_product_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id'          => 0,
        'type'        => '',
        'show_price'  => 'yes',
        'show_button' => 'yes',
        'button_text' => 'Заказать',
        'button_url'  => '',
    ), $atts);

    $post = null;

    if ($atts['id']) {
        $post = get_post(intval($atts['id']));
    } elseif ($atts['type']) {
        $posts = get_posts(array(
            'post_type'      => StarReg_Post_Type::SLUG,
            'meta_key'       => '_startreg_product_type',
            'meta_value'     => sanitize_text_field($atts['type']),
            'posts_per_page' => 1,
        ));
        $post = !empty($posts) ? $posts[0] : null;
    }

    if (!$post) {
        return '';
    }

    $price = get_post_meta($post->ID, '_startreg_price', true);
    $sale_price = get_post_meta($post->ID, '_startreg_sale_price', true);
    $term = get_post_meta($post->ID, '_startreg_term', true);
    $order_url = $atts['button_url'] ?: get_post_meta($post->ID, '_startreg_order_url', true);

    ob_start();
    ?>
    <div class="startreg-product-card" data-product-id="<?php echo esc_attr($post->ID); ?>">
        <?php if (has_post_thumbnail($post->ID)): ?>
            <div class="startreg-product-image">
                <?php echo get_the_post_thumbnail($post->ID, 'medium'); ?>
            </div>
        <?php endif; ?>

        <div class="startreg-product-info">
            <h3 class="startreg-product-title">
                <a href="<?php echo esc_url(get_permalink($post->ID)); ?>">
                    <?php echo esc_html($post->post_title); ?>
                </a>
            </h3>

            <?php if ($post->post_excerpt): ?>
                <p class="startreg-product-excerpt"><?php echo esc_html($post->post_excerpt); ?></p>
            <?php endif; ?>

            <?php if ($atts['show_price'] === 'yes' && $price): ?>
                <div class="startreg-product-pricing">
                    <?php if ($sale_price && floatval($sale_price) > 0): ?>
                        <span class="startreg-price-old"><?php echo esc_html(number_format($price, 0, ',', ' ')); ?> ₽</span>
                        <span class="startreg-price-current"><?php echo esc_html(number_format($sale_price, 0, ',', ' ')); ?> ₽</span>
                    <?php else: ?>
                        <span class="startreg-price-current">
                            от <?php echo esc_html(number_format($price, 0, ',', ' ')); ?> ₽
                        </span>
                    <?php endif; ?>

                    <?php if ($term): ?>
                        <span class="startreg-price-term">/<?php echo esc_html($term); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($atts['show_button'] === 'yes'): ?>
                <div class="startreg-product-action">
                    <a href="<?php echo esc_url($order_url ?: get_permalink($post->ID)); ?>"
                       class="startreg-button startreg-button-primary">
                        <?php echo esc_html($atts['button_text']); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('startreg_product', 'startreg_product_shortcode');


/**
 * Product catalog/grid shortcode
 * Usage: [startreg_products category="Хостинг" columns="3" limit="6"]
 */
function startreg_products_shortcode($atts) {
    $atts = shortcode_atts(array(
        'category'    => '',
        'type'        => '',
        'columns'     => 3,
        'limit'       => 12,
        'orderby'     => 'menu_order',
        'order'       => 'ASC',
        'show_price'  => 'yes',
        'show_button' => 'yes',
        'button_text' => 'Подробнее',
    ), $atts);

    $args = array(
        'post_type'      => StarReg_Post_Type::SLUG,
        'posts_per_page' => intval($atts['limit']),
        'orderby'        => $atts['orderby'],
        'order'          => $atts['order'],
        'post_status'    => 'publish',
    );

    // Filter by taxonomy category
    if ($atts['category']) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => StarReg_Post_Type::TAXONOMY_CATEGORY,
                'field'    => 'name',
                'terms'    => sanitize_text_field($atts['category']),
            ),
        );
    }

    // Filter by product type meta
    if ($atts['type']) {
        $args['meta_query'] = array(
            array(
                'key'   => '_startreg_product_type',
                'value' => sanitize_text_field($atts['type']),
            ),
        );
    }

    $products = new WP_Query($args);

    if (!$products->have_posts()) {
        return '<p class="startreg-no-products">Продукты не найдены</p>';
    }

    $columns = max(1, min(4, intval($atts['columns'])));

    ob_start();
    ?>
    <div class="startreg-products-grid startreg-columns-<?php echo $columns; ?>">
        <?php while ($products->have_posts()): $products->the_post();
            $post_id = get_the_ID();
            $price = get_post_meta($post_id, '_startreg_price', true);
            $sale_price = get_post_meta($post_id, '_startreg_sale_price', true);
            $term = get_post_meta($post_id, '_startreg_term', true);
            $product_type = get_post_meta($post_id, '_startreg_product_type', true);
        ?>
            <div class="startreg-product-card" data-type="<?php echo esc_attr($product_type); ?>">
                <?php if (has_post_thumbnail()): ?>
                    <div class="startreg-product-image">
                        <a href="<?php the_permalink(); ?>">
                            <?php the_post_thumbnail('medium'); ?>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="startreg-product-info">
                    <h3 class="startreg-product-title">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h3>

                    <?php if (has_excerpt()): ?>
                        <p class="startreg-product-excerpt"><?php the_excerpt(); ?></p>
                    <?php endif; ?>

                    <?php if ($atts['show_price'] === 'yes' && $price): ?>
                        <div class="startreg-product-pricing">
                            <?php if ($sale_price && floatval($sale_price) > 0): ?>
                                <span class="startreg-price-old"><?php echo esc_html(number_format($price, 0, ',', ' ')); ?> ₽</span>
                                <span class="startreg-price-current"><?php echo esc_html(number_format($sale_price, 0, ',', ' ')); ?> ₽</span>
                            <?php else: ?>
                                <span class="startreg-price-current">
                                    от <?php echo esc_html(number_format($price, 0, ',', ' ')); ?> ₽
                                </span>
                            <?php endif; ?>

                            <?php if ($term): ?>
                                <span class="startreg-price-term">/<?php echo esc_html($term); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($atts['show_button'] === 'yes'): ?>
                        <div class="startreg-product-action">
                            <a href="<?php the_permalink(); ?>" class="startreg-button">
                                <?php echo esc_html($atts['button_text']); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('startreg_products', 'startreg_products_shortcode');


/**
 * Product pricing table shortcode
 * Usage: [startreg_pricing_table ids="123,456,789"]
 */
function startreg_pricing_table_shortcode($atts) {
    $atts = shortcode_atts(array(
        'ids'        => '',
        'category'   => '',
        'highlight'  => '',
        'columns'    => 3,
    ), $atts);

    $args = array(
        'post_type'      => StarReg_Post_Type::SLUG,
        'posts_per_page' => 10,
        'post_status'    => 'publish',
    );

    if ($atts['ids']) {
        $args['post__in'] = array_map('intval', explode(',', $atts['ids']));
        $args['orderby'] = 'post__in';
    } elseif ($atts['category']) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => StarReg_Post_Type::TAXONOMY_CATEGORY,
                'field'    => 'name',
                'terms'    => sanitize_text_field($atts['category']),
            ),
        );
    }

    $products = new WP_Query($args);

    if (!$products->have_posts()) {
        return '';
    }

    $highlight_id = intval($atts['highlight']);
    $columns = max(1, min(4, intval($atts['columns'])));

    ob_start();
    ?>
    <div class="startreg-pricing-table startreg-columns-<?php echo $columns; ?>">
        <?php while ($products->have_posts()): $products->the_post();
            $post_id = get_the_ID();
            $price = get_post_meta($post_id, '_startreg_price', true);
            $sale_price = get_post_meta($post_id, '_startreg_sale_price', true);
            $term = get_post_meta($post_id, '_startreg_term', true);
            $features_json = get_post_meta($post_id, '_startreg_features', true);
            $features = $features_json ? json_decode($features_json, true) : array();
            $is_highlighted = ($post_id === $highlight_id);
        ?>
            <div class="startreg-pricing-column <?php echo $is_highlighted ? 'startreg-pricing-highlighted' : ''; ?>">
                <?php if ($is_highlighted): ?>
                    <div class="startreg-pricing-badge">Популярный</div>
                <?php endif; ?>

                <div class="startreg-pricing-header">
                    <h3 class="startreg-pricing-name"><?php the_title(); ?></h3>

                    <div class="startreg-pricing-price">
                        <?php if ($sale_price && floatval($sale_price) > 0): ?>
                            <span class="startreg-price-old"><?php echo esc_html(number_format($price, 0, ',', ' ')); ?> ₽</span>
                            <span class="startreg-price-amount"><?php echo esc_html(number_format($sale_price, 0, ',', ' ')); ?></span>
                        <?php elseif ($price): ?>
                            <span class="startreg-price-amount"><?php echo esc_html(number_format($price, 0, ',', ' ')); ?></span>
                        <?php endif; ?>
                        <span class="startreg-price-currency">₽</span>
                        <?php if ($term): ?>
                            <span class="startreg-price-term">/<?php echo esc_html($term); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($features): ?>
                    <ul class="startreg-pricing-features">
                        <?php foreach ($features as $feature): ?>
                            <li><?php echo esc_html($feature['name']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="startreg-pricing-footer">
                    <a href="<?php the_permalink(); ?>" class="startreg-button <?php echo $is_highlighted ? 'startreg-button-primary' : ''; ?>">
                        Заказать
                    </a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('startreg_pricing_table', 'startreg_pricing_table_shortcode');
