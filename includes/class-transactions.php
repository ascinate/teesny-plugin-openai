<?php
if (!defined('ABSPATH')) exit;

class Teesney_Transactions {

    public static function record($user_id, $amount, $type = 'adjustment', $note = '', $related_id = 0) {
        $user_id = intval($user_id);
        $amount = intval($amount);

        if ($user_id <= 0 || $amount == 0) return false;

        $balance = Teesney_Wallet::get_balance($user_id);
        $new_balance = $balance + $amount;

        // store transaction as an array in user meta (append)
        $tx = [
            'id' => uniqid('tx_'),
            'time' => current_time('mysql'),
            'amount' => $amount,
            'type' => $type,
            'note' => sanitize_text_field($note),
            'related_id' => intval($related_id),
            'balance_after' => $new_balance,
        ];

        $existing = get_user_meta($user_id, 'teesney_transactions', true);
        if (!is_array($existing)) $existing = [];
        $existing[] = $tx;
        update_user_meta($user_id, 'teesney_transactions', $existing);

        // Update balance meta to the new balance (this assumes caller already adjusted balance via Wallet::add_coins or deduct_coins)
        update_user_meta($user_id, 'teesney_coins_balance', $new_balance);

        return $tx;
    }
}
