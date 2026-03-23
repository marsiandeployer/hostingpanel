<?php
/**
 * Client Area — личный кабинет клиента
 * Разделы: заказы, счета, домены, настройки, биллинг
 */

if (!defined('ABSPATH')) exit;

class StarReg_Client_Area {

    public static function init() {
        add_shortcode('startreg_client_area', [__CLASS__, 'render']);
        add_action('init', [__CLASS__, 'register_rewrite']);
        add_filter('query_vars', [__CLASS__, 'add_query_vars']);
        add_action('wp_ajax_startreg_save_contact', [__CLASS__, 'ajax_save_contact']);
        add_action('wp_ajax_startreg_topup_balance', [__CLASS__, 'ajax_topup_balance']);
        add_action('wp_ajax_startreg_pay_invoice', [__CLASS__, 'ajax_pay_invoice']);
    }

    public static function register_rewrite() {
        add_rewrite_rule('^clientarea/([a-z_-]+)/?$', 'index.php?pagename=clientarea&ca_section=$matches[1]', 'top');
        add_rewrite_rule('^clientarea/?$', 'index.php?pagename=clientarea', 'top');
    }

    public static function add_query_vars($vars) {
        $vars[] = 'ca_section';
        return $vars;
    }

    public static function render() {
        if (!is_user_logged_in()) {
            return '<div class="startreg-ca-login-required"><p>Пожалуйста, <a href="' . wp_login_url(get_permalink()) . '">войдите</a> для доступа к личному кабинету.</p></div>';
        }

        $section = get_query_var('ca_section', 'orders');
        $allowed = ['orders', 'invoices', 'domains', 'settings', 'billing'];
        if (!in_array($section, $allowed)) $section = 'orders';

        ob_start();
        self::render_layout($section);
        return ob_get_clean();
    }

    private static function render_layout($section) {
        $user = wp_get_current_user();
        $balance = StarReg_Billing::get_balance($user->ID);
        ?>
        <div class="startreg-ca">
            <div class="startreg-ca-sidebar">
                <div class="startreg-ca-user">
                    <div class="startreg-ca-avatar"><?php echo esc_html(mb_strtoupper(mb_substr($user->display_name, 0, 1))); ?></div>
                    <div class="startreg-ca-username"><?php echo esc_html($user->display_name); ?></div>
                    <div class="startreg-ca-balance-badge">₽ <?php echo number_format($balance, 2, '.', ' '); ?></div>
                </div>
                <nav class="startreg-ca-nav">
                    <?php
                    $menu = [
                        'orders'   => ['icon' => '📦', 'label' => 'Мои заказы'],
                        'invoices' => ['icon' => '🧾', 'label' => 'Мои счета'],
                        'domains'  => ['icon' => '🌐', 'label' => 'Мои домены'],
                        'settings' => ['icon' => '⚙️', 'label' => 'Мои настройки'],
                        'billing'  => ['icon' => '💳', 'label' => 'Мой биллинг'],
                    ];
                    foreach ($menu as $key => $item):
                        $url = home_url('/clientarea/' . $key . '/');
                        $active = $section === $key ? ' active' : '';
                    ?>
                    <a href="<?php echo esc_url($url); ?>" class="startreg-ca-nav-item<?php echo $active; ?>">
                        <span class="startreg-ca-nav-icon"><?php echo $item['icon']; ?></span>
                        <?php echo esc_html($item['label']); ?>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="startreg-ca-content">
                <?php
                switch ($section) {
                    case 'orders':   self::section_orders();   break;
                    case 'invoices': self::section_invoices();  break;
                    case 'domains':  self::section_domains();   break;
                    case 'settings': self::section_settings();  break;
                    case 'billing':  self::section_billing();   break;
                }
                ?>
            </div>
        </div>
        <?php
    }

    // ── ЗАКАЗЫ ────────────────────────────────────────────────────────────────

    private static function section_orders() {
        $orders = wc_get_orders(['customer' => get_current_user_id(), 'limit' => 50]);
        ?>
        <h2>Мои заказы</h2>
        <?php if (empty($orders)): ?>
            <p class="startreg-ca-empty">У вас пока нет заказов.</p>
        <?php else: ?>
        <table class="startreg-ca-table">
            <thead><tr><th>№</th><th>Дата</th><th>Состав</th><th>Сумма</th><th>Статус</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order):
                $status_labels = [
                    'pending'    => ['Ожидает оплаты', 'warn'],
                    'processing' => ['В обработке', 'info'],
                    'completed'  => ['Выполнен', 'success'],
                    'cancelled'  => ['Отменён', 'error'],
                    'refunded'   => ['Возвращён', 'error'],
                    'on-hold'    => ['На удержании', 'warn'],
                ];
                $st = $status_labels[$order->get_status()] ?? [$order->get_status(), 'info'];
                $items = [];
                foreach ($order->get_items() as $item) $items[] = $item->get_name();
            ?>
            <tr>
                <td>#<?php echo $order->get_id(); ?></td>
                <td><?php echo $order->get_date_created()->date('d.m.Y'); ?></td>
                <td><?php echo esc_html(implode(', ', $items)); ?></td>
                <td><?php echo $order->get_formatted_order_total(); ?></td>
                <td><span class="startreg-badge startreg-badge-<?php echo $st[1]; ?>"><?php echo $st[0]; ?></span></td>
                <td><a href="<?php echo $order->get_view_order_url(); ?>" class="startreg-ca-btn-sm">Детали</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php
    }

    // ── СЧЕТА ─────────────────────────────────────────────────────────────────

    private static function section_invoices() {
        global $wpdb;
        $user_id = get_current_user_id();
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}startreg_transactions WHERE user_id=%d ORDER BY created_at DESC LIMIT 100",
            $user_id
        ));
        ?>
        <h2>Мои счета</h2>
        <?php if (empty($rows)): ?>
            <p class="startreg-ca-empty">Счетов пока нет.</p>
        <?php else: ?>
        <table class="startreg-ca-table">
            <thead><tr><th>Дата</th><th>Описание</th><th>Сумма</th><th>Тип</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $is_debit = in_array($row->type, ['payment', 'service_charge']);
            ?>
            <tr>
                <td><?php echo date('d.m.Y H:i', strtotime($row->created_at)); ?></td>
                <td><?php echo esc_html($row->description); ?></td>
                <td class="<?php echo $is_debit ? 'startreg-negative' : 'startreg-positive'; ?>">
                    <?php echo $is_debit ? '-' : '+'; ?><?php echo number_format(abs($row->amount), 2, '.', ' '); ?> ₽
                </td>
                <td><span class="startreg-badge"><?php echo esc_html($row->type); ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php
    }

    // ── ДОМЕНЫ ────────────────────────────────────────────────────────────────

    private static function section_domains() {
        $user_id = get_current_user_id();
        // Collect domains from WooCommerce orders
        $orders = wc_get_orders(['customer' => $user_id, 'status' => ['completed', 'processing'], 'limit' => -1]);
        $domains = [];
        foreach ($orders as $order) {
            $d = $order->get_meta('_startreg_domain');
            if ($d) $domains[] = ['domain' => $d, 'order_id' => $order->get_id(), 'date' => $order->get_date_created()->date('d.m.Y')];
        }
        ?>
        <h2>Мои домены</h2>
        <?php if (empty($domains)): ?>
            <p class="startreg-ca-empty">У вас пока нет зарегистрированных доменов.</p>
        <?php else: ?>
        <table class="startreg-ca-table">
            <thead><tr><th>Домен</th><th>Дата регистрации</th><th>Заказ</th><th>Действия</th></tr></thead>
            <tbody>
            <?php foreach ($domains as $d): ?>
            <tr>
                <td><strong><?php echo esc_html($d['domain']); ?></strong></td>
                <td><?php echo esc_html($d['date']); ?></td>
                <td>#<?php echo $d['order_id']; ?></td>
                <td>
                    <a href="#" class="startreg-ca-btn-sm">DNS</a>
                    <a href="#" class="startreg-ca-btn-sm">Продлить</a>
                    <a href="#" class="startreg-ca-btn-sm">WHOIS</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php
    }

    // ── НАСТРОЙКИ ─────────────────────────────────────────────────────────────

    private static function section_settings() {
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        global $wpdb;
        $contact = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}startreg_contact_data WHERE user_id=%d", $user_id
        ), ARRAY_A) ?: [];
        $saved = isset($_GET['saved']) ? 'success' : '';
        ?>
        <h2>Мои настройки</h2>
        <?php if ($saved): ?><div class="startreg-notice startreg-notice-success">Настройки сохранены.</div><?php endif; ?>
        <form class="startreg-ca-form" id="startreg-contact-form">
            <?php wp_nonce_field('startreg_save_contact'); ?>
            <h3>Профиль</h3>
            <div class="startreg-ca-row">
                <label>Email<input type="email" name="email" value="<?php echo esc_attr($user->user_email); ?>" readonly /></label>
                <label>Имя пользователя<input type="text" value="<?php echo esc_attr($user->user_login); ?>" readonly /></label>
            </div>
            <h3>Данные для регистрации доменов</h3>
            <div class="startreg-ca-row">
                <label>Имя<input type="text" name="first_name" value="<?php echo esc_attr($contact['first_name'] ?? ''); ?>" /></label>
                <label>Фамилия<input type="text" name="last_name" value="<?php echo esc_attr($contact['last_name'] ?? ''); ?>" /></label>
            </div>
            <div class="startreg-ca-row">
                <label>Телефон<input type="tel" name="phone" value="<?php echo esc_attr($contact['phone'] ?? ''); ?>" placeholder="+7..." /></label>
                <label>Компания<input type="text" name="company" value="<?php echo esc_attr($contact['company'] ?? ''); ?>" /></label>
            </div>
            <div class="startreg-ca-row">
                <label>Страна<input type="text" name="country" value="<?php echo esc_attr($contact['country'] ?? 'RU'); ?>" /></label>
                <label>Город<input type="text" name="city" value="<?php echo esc_attr($contact['city'] ?? ''); ?>" /></label>
            </div>
            <div class="startreg-ca-row">
                <label>Адрес<input type="text" name="address" value="<?php echo esc_attr($contact['address'] ?? ''); ?>" /></label>
                <label>Индекс<input type="text" name="zip" value="<?php echo esc_attr($contact['zip'] ?? ''); ?>" /></label>
            </div>
            <button type="submit" class="startreg-ca-btn">Сохранить</button>
        </form>
        <script>
        document.getElementById('startreg-contact-form').addEventListener('submit', function(e){
            e.preventDefault();
            var data = new FormData(this);
            data.append('action', 'startreg_save_contact');
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {method:'POST', body: data})
                .then(r=>r.json()).then(r=>{
                    if(r.success) window.location.search='?saved=1';
                    else alert(r.data||'Ошибка');
                });
        });
        </script>
        <?php
    }

    // ── БИЛЛИНГ ───────────────────────────────────────────────────────────────

    private static function section_billing() {
        $user_id = get_current_user_id();
        $balance = StarReg_Billing::get_balance($user_id);
        $topup_amounts = [500, 1000, 2000, 5000];
        ?>
        <h2>Мой биллинг</h2>
        <div class="startreg-ca-billing-top">
            <div class="startreg-ca-balance-card">
                <div class="startreg-ca-balance-label">Текущий баланс</div>
                <div class="startreg-ca-balance-amount">₽ <?php echo number_format($balance, 2, '.', ' '); ?></div>
            </div>
            <div class="startreg-ca-topup-card">
                <div class="startreg-ca-balance-label">Пополнить баланс</div>
                <div class="startreg-ca-topup-amounts">
                    <?php foreach ($topup_amounts as $a): ?>
                        <button class="startreg-topup-btn" data-amount="<?php echo $a; ?>">+<?php echo $a; ?> ₽</button>
                    <?php endforeach; ?>
                    <div class="startreg-topup-custom">
                        <input type="number" id="startreg-custom-amount" placeholder="Своя сумма" min="100" />
                        <button id="startreg-topup-custom-btn">Пополнить</button>
                    </div>
                </div>
            </div>
        </div>
        <h3>История транзакций</h3>
        <?php
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}startreg_transactions WHERE user_id=%d ORDER BY created_at DESC LIMIT 50",
            $user_id
        ));
        if (empty($rows)): ?>
            <p class="startreg-ca-empty">Транзакций пока нет.</p>
        <?php else: ?>
        <table class="startreg-ca-table">
            <thead><tr><th>Дата</th><th>Описание</th><th>Сумма</th><th>Баланс после</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $is_debit = $row->amount < 0;
            ?>
            <tr>
                <td><?php echo date('d.m.Y H:i', strtotime($row->created_at)); ?></td>
                <td><?php echo esc_html($row->description); ?></td>
                <td class="<?php echo $is_debit ? 'startreg-negative' : 'startreg-positive'; ?>">
                    <?php echo $is_debit ? '' : '+'; ?><?php echo number_format($row->amount, 2, '.', ' '); ?> ₽
                </td>
                <td><?php echo number_format($row->balance_after, 2, '.', ' '); ?> ₽</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <script>
        document.querySelectorAll('.startreg-topup-btn').forEach(btn=>{
            btn.addEventListener('click', function(){
                startreg_topup(this.dataset.amount);
            });
        });
        document.getElementById('startreg-topup-custom-btn').addEventListener('click', function(){
            var amt = document.getElementById('startreg-custom-amount').value;
            if(amt >= 100) startreg_topup(amt);
            else alert('Минимальная сумма пополнения — 100 ₽');
        });
        function startreg_topup(amount){
            var fd = new FormData();
            fd.append('action','startreg_topup_balance');
            fd.append('amount', amount);
            fd.append('_wpnonce','<?php echo wp_create_nonce('startreg_topup_balance'); ?>');
            fetch('<?php echo admin_url('admin-ajax.php'); ?>',{method:'POST',body:fd})
                .then(r=>r.json()).then(r=>{
                    if(r.success && r.data.redirect) window.location.href=r.data.redirect;
                    else alert(r.data||'Ошибка');
                });
        }
        </script>
        <?php
    }

    // ── AJAX ──────────────────────────────────────────────────────────────────

    public static function ajax_save_contact() {
        if (!is_user_logged_in()) wp_send_json_error('Не авторизован');
        check_ajax_referer('startreg_save_contact');

        $user_id = get_current_user_id();
        global $wpdb;
        $table = $wpdb->prefix . 'startreg_contact_data';

        $fields = ['first_name','last_name','phone','company','country','city','address','zip'];
        $data = ['user_id' => $user_id];
        foreach ($fields as $f) {
            $data[$f] = sanitize_text_field($_POST[$f] ?? '');
        }

        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE user_id=%d", $user_id));
        if ($exists) {
            $wpdb->update($table, $data, ['user_id' => $user_id]);
        } else {
            $wpdb->insert($table, $data);
        }
        wp_send_json_success('OK');
    }

    public static function ajax_topup_balance() {
        if (!is_user_logged_in()) wp_send_json_error('Не авторизован');
        check_ajax_referer('startreg_topup_balance');

        $amount = floatval($_POST['amount'] ?? 0);
        if ($amount < 100) wp_send_json_error('Минимальная сумма — 100 ₽');

        // Create WooCommerce order for top-up
        $order = wc_create_order(['customer_id' => get_current_user_id()]);
        $product = new WC_Product();
        $product->set_name('Пополнение баланса');
        $product->set_price($amount);
        $product->set_regular_price($amount);

        $order->add_product($product, 1);
        $order->update_meta_data('_startreg_topup', true);
        $order->update_meta_data('_startreg_topup_user', get_current_user_id());
        $order->update_meta_data('_startreg_topup_amount', $amount);
        $order->set_payment_method('');
        $order->calculate_totals();
        $order->save();

        wp_send_json_success(['redirect' => $order->get_checkout_payment_url()]);
    }
}
