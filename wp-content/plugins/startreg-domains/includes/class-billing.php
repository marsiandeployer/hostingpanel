<?php
/**
 * Billing — управление балансом клиентов
 */
if (!defined('ABSPATH')) exit;

class StarReg_Billing {

    public static function get_balance($user_id) {
        global $wpdb;
        $val = $wpdb->get_var($wpdb->prepare(
            "SELECT balance FROM {$wpdb->prefix}startreg_balance WHERE user_id=%d",
            $user_id
        ));
        return floatval($val ?? 0);
    }

    public static function add_funds($user_id, $amount, $description = 'Пополнение баланса') {
        global $wpdb;
        $balance = self::get_balance($user_id);
        $new_balance = $balance + floatval($amount);

        // Upsert balance
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}startreg_balance WHERE user_id=%d", $user_id
        ));
        if ($exists) {
            $wpdb->update("{$wpdb->prefix}startreg_balance", ['balance' => $new_balance, 'updated_at' => current_time('mysql')], ['user_id' => $user_id]);
        } else {
            $wpdb->insert("{$wpdb->prefix}startreg_balance", ['user_id' => $user_id, 'balance' => $new_balance, 'updated_at' => current_time('mysql')]);
        }

        // Log transaction
        $wpdb->insert("{$wpdb->prefix}startreg_transactions", [
            'user_id'      => $user_id,
            'type'         => 'topup',
            'amount'       => floatval($amount),
            'balance_after'=> $new_balance,
            'description'  => $description,
            'created_at'   => current_time('mysql'),
        ]);

        return $new_balance;
    }

    public static function charge($user_id, $amount, $description = 'Услуга') {
        $balance = self::get_balance($user_id);
        if ($balance < $amount) return false;

        global $wpdb;
        $new_balance = $balance - floatval($amount);
        $wpdb->update("{$wpdb->prefix}startreg_balance", ['balance' => $new_balance, 'updated_at' => current_time('mysql')], ['user_id' => $user_id]);
        $wpdb->insert("{$wpdb->prefix}startreg_transactions", [
            'user_id'      => $user_id,
            'type'         => 'charge',
            'amount'       => -floatval($amount),
            'balance_after'=> $new_balance,
            'description'  => $description,
            'created_at'   => current_time('mysql'),
        ]);
        return $new_balance;
    }

    /**
     * Hook: пополняем баланс когда order со статусом completed и _startreg_topup=true
     */
    public static function on_order_completed($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;
        if (!$order->get_meta('_startreg_topup')) return;
        if ($order->get_meta('_startreg_topup_credited')) return;

        $user_id = $order->get_meta('_startreg_topup_user');
        $amount  = floatval($order->get_meta('_startreg_topup_amount'));

        if (!$user_id || !$amount) return;

        self::add_funds($user_id, $amount, 'Пополнение по заказу #' . $order_id);
        $order->update_meta_data('_startreg_topup_credited', true);
        $order->add_order_note("Баланс пользователя $user_id пополнен на {$amount} ₽");
        $order->save();
    }

    public static function install_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}startreg_balance (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            balance decimal(12,2) NOT NULL DEFAULT 0.00,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset;");

        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}startreg_transactions (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            type varchar(32) NOT NULL,
            amount decimal(12,2) NOT NULL,
            balance_after decimal(12,2) NOT NULL DEFAULT 0.00,
            description varchar(255) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset;");

        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}startreg_contact_data (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            first_name varchar(100) DEFAULT '',
            last_name varchar(100) DEFAULT '',
            phone varchar(32) DEFAULT '',
            company varchar(128) DEFAULT '',
            country varchar(8) DEFAULT 'RU',
            city varchar(100) DEFAULT '',
            address varchar(255) DEFAULT '',
            zip varchar(16) DEFAULT '',
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset;");
    }
}

// Hook: зачислить баланс после оплаты
add_action('woocommerce_order_status_completed', ['StarReg_Billing', 'on_order_completed'], 20, 1);
