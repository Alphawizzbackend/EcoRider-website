<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Razorpay orders, payment checks and refunds. TEST MODE ONLY: any key that is not a test key is refused.
//
// Every payment belongs to one order that this server created for one user, one purpose, one amount and one
// reference (the booking details). A payment ID alone is never enough.
//
// razorpay_payments.status: new (order created), paid (checked with Razorpay), used (booking or wallet done),
//                           closed (never paid)
// razorpay_payments.refund_status: pending, processed, failed
class Razorpay_service
{
    const TABLE = 'razorpay_payments';

    // A payment that was not used for a booking or a wallet after this time is sent back
    const UNUSED_REFUND_MINUTES = 30;
    const ORDER_CLOSE_HOURS = 72;

    private $db;
    private $settings;

    public function __construct()
    {
        $CI = &get_instance();
        $CI->config->load('razorpay');
        $this->settings = $CI->config->item('razorpay');
        $this->db = $CI->db;
    }

    public function is_ready()
    {
        return strpos((string) $this->settings['key_id'], 'rzp_test_') === 0
            && $this->settings['key_secret'] !== ''
            && preg_match('#^(https://api\.razorpay\.com/|http://127\.0\.0\.1:)#', $this->settings['api_url']) === 1
            && $this->db->table_exists(self::TABLE);
    }

    // $owner: user_type (customer or driver), user_id, purpose (booking or wallet), amount_paise, reference
    // Returns what the app needs to open the payment page, or null
    public function create_order($owner)
    {
        if (!$this->is_ready() || $owner['amount_paise'] < 100) {
            return null;
        }
        $this->db->insert(self::TABLE, $this->owner_columns($owner) + ['status' => 'new', 'created_at' => date('Y-m-d H:i:s')]);
        $id = $this->db->insert_id();
        $order = $this->call('POST', '/orders', [
            'amount' => (int) $owner['amount_paise'],
            'currency' => 'INR',
            'receipt' => 'ecorider_' . $id,
            'notes' => ['payment_row' => (string) $id, 'user' => $owner['user_type'] . ' ' . $owner['user_id'], 'purpose' => $owner['purpose']],
        ]);
        if ($order['code'] != 200 || empty($order['body']['id']) || (int) $order['body']['amount'] !== (int) $owner['amount_paise']) {
            return null;
        }
        $this->db->where('id', $id)->update(self::TABLE, ['order_id' => $order['body']['id']]);
        return ['order_id' => $order['body']['id'], 'key_id' => $this->settings['key_id'], 'amount_paise' => (int) $owner['amount_paise']];
    }

    // The exact amount in paise that this order was created for, 0 for an unknown order
    public function order_amount($order_id)
    {
        if (!$this->is_ready()) {
            return 0;
        }
        $row = $this->db->where('order_id', (string) $order_id)->get(self::TABLE)->row_array();
        return empty($row) ? 0 : (int) $row['amount_paise'];
    }

    // Returns ['result' => paid | used | pending | refused, 'message' => ..., 'id' => row id, 'booking_id' => ...]
    // used: the same correct request was already completed, so the caller repeats its first answer
    // pending: Razorpay could not be asked. Nothing may be booked or credited; the same call can be repeated.
    public function check_payment($owner, $order_id, $payment_id, $signature)
    {
        if (!$this->is_ready()) {
            return $this->answer('refused', 'Online payment is not available');
        }
        $row = $this->db->where('order_id', (string) $order_id)->get(self::TABLE)->row_array();
        if (empty($row)) {
            return $this->answer('refused', 'Unknown payment order');
        }
        foreach ($this->owner_columns($owner) as $column => $value) {
            if ((string) $row[$column] !== (string) $value) {
                return $this->answer('refused', 'This payment does not belong to this request');
            }
        }
        $expected = hash_hmac('sha256', $row['order_id'] . '|' . $payment_id, $this->settings['key_secret']);
        if (!is_string($signature) || !hash_equals($expected, $signature)) {
            return $this->answer('refused', 'The payment could not be verified');
        }
        if ($row['refund_status'] !== null || $row['status'] === 'closed') {
            return $this->answer('refused', 'This payment was sent back. Please pay again.');
        }
        if ($row['payment_id'] !== null && $row['payment_id'] !== $payment_id) {
            return $this->answer('refused', 'This order is already paid');
        }
        if ($row['status'] === 'used') {
            return $this->answer('used', '', $row['id'], $row['booking_id']);
        }

        $payment = $this->call('GET', '/payments/' . rawurlencode($payment_id));
        if ($payment['code'] == 200 && ($payment['body']['status'] ?? '') === 'authorized' && $this->matches($payment['body'], $row, $payment_id)) {
            $payment = $this->call('POST', '/payments/' . rawurlencode($payment_id) . '/capture', ['amount' => (int) $row['amount_paise'], 'currency' => 'INR']);
        }
        if ($payment['code'] == 0 || $payment['code'] == 429 || $payment['code'] >= 500) {
            return $this->answer('pending', 'The payment is being checked. Please try again in a moment.', $row['id']);
        }
        if ($payment['code'] != 200 || !$this->matches($payment['body'], $row, $payment_id)
            || $payment['body']['status'] !== 'captured' || !empty($payment['body']['amount_refunded'])) {
            return $this->answer('refused', 'The payment could not be verified');
        }

        $this->db->where('id', $row['id'])->where('status', 'new')->update(self::TABLE, ['status' => 'paid', 'payment_id' => $payment_id]);
        return $this->answer('paid', '', $row['id']);
    }

    // Spends a checked payment once. Call it in the same transaction that saves the booking or the wallet credit.
    public function use_payment($id, $booking_id = null)
    {
        $this->db->where('id', $id)->where('status', 'paid')->where('refund_status IS NULL', null, false)
            ->update(self::TABLE, ['status' => 'used', 'booking_id' => $booking_id]);
        return $this->db->affected_rows() === 1;
    }

    public function is_used($id)
    {
        return $this->db->where('id', $id)->where('status', 'used')->count_all_results(self::TABLE) === 1;
    }

    public function booking_of($id)
    {
        return $this->db->where('id', $id)->get(self::TABLE)->row('booking_id');
    }

    // Sends back money that was paid but never became a booking or wallet credit, for example
    // because the phone lost its connection. Called by the Auto_cancel command.
    public function refund_unused()
    {
        if (!$this->is_ready()) {
            return [];
        }
        $refunded = [];
        $rows = $this->db->where_in('status', ['new', 'paid'])->where('refund_status IS NULL', null, false)->where('order_id IS NOT NULL', null, false)
            ->where('created_at <', date('Y-m-d H:i:s', time() - self::UNUSED_REFUND_MINUTES * 60))
            ->order_by('id')->limit(100)->get(self::TABLE)->result_array();
        foreach ($rows as $row) {
            $reply = $this->call('GET', '/orders/' . rawurlencode($row['order_id']) . '/payments');
            if ($reply['code'] != 200 || !isset($reply['body']['items'])) {
                continue;
            }
            foreach ($reply['body']['items'] as $payment) {
                if (($payment['status'] ?? '') === 'captured' && $this->matches($payment, $row, $payment['id'])) {
                    $this->db->where('id', $row['id'])->where('status', 'new')->update(self::TABLE, ['status' => 'paid', 'payment_id' => $payment['id']]);
                    $row['status'] = 'paid';
                    if (in_array($this->start_refund($row, (int) $row['amount_paise']), ['pending', 'processed'], true)) {
                        $refunded[] = $row['id'];
                    }
                    continue 2;
                }
            }
            if (strtotime($row['created_at']) < time() - self::ORDER_CLOSE_HOURS * 3600) {
                $this->db->where('id', $row['id'])->where('status', 'new')->update(self::TABLE, ['status' => 'closed']);
            }
        }
        return $refunded;
    }

    // Sends the online payment of a cancelled booking back through Razorpay. Never touches the wallet.
    // Returns none, processed, pending, failed, or manual (paid online, but this server never verified the payment)
    public function refund_booking($booking, $cancel_charge = 0)
    {
        $media = strtolower(trim((string) $booking['payment_media']));
        if (!empty($booking['is_wallet_used']) || in_array($media, ['', 'cash', 'wallet', 'wallet_payment'], true)) {
            return 'none';
        }
        $row = $this->db->table_exists(self::TABLE)
            ? $this->db->where('booking_id', $booking['id'])->where('status', 'used')->get(self::TABLE)->row_array() : null;
        if (empty($row)) {
            error_log('[ONLINE_REFUND] Booking ' . $booking['id'] . ' has no verified online payment. Check it in the Razorpay dashboard.');
            return 'manual';
        }
        return $this->start_refund($row, (int) $row['amount_paise'] - (int) round($cancel_charge * 100));
    }

    public function retry_refunds()
    {
        if (!$this->is_ready()) {
            return;
        }
        foreach ($this->db->where('refund_status', 'pending')->order_by('id')->limit(50)->get(self::TABLE)->result_array() as $row) {
            $this->send_refund($row);
        }
    }

    private function start_refund($row, $paise)
    {
        if ($paise <= 0) {
            return 'none';
        }
        // The amount is fixed by the first request, so a repeated request can only repeat the same refund
        // and a payment that becomes used at this very moment is not refunded
        $this->db->where('id', $row['id'])->where('status', $row['status'])->where('refund_status IS NULL', null, false)
            ->update(self::TABLE, ['refund_status' => 'pending', 'refund_paise' => min($paise, (int) $row['amount_paise'])]);
        $row = $this->db->where('id', $row['id'])->get(self::TABLE)->row_array();
        return $row['refund_status'] === 'pending' ? $this->send_refund($row) : ($row['refund_status'] ?? 'none');
    }

    private function send_refund($row)
    {
        if (!$this->is_ready()) {
            return 'pending';
        }
        $path = '/payments/' . rawurlencode($row['payment_id']);
        $refund = $row['refund_id']
            ? $this->call('GET', $path . '/refunds/' . rawurlencode($row['refund_id']))
            : $this->call('POST', $path . '/refund', ['amount' => (int) $row['refund_paise']], 'ecorider_refund_' . $row['id']);

        $status = 'pending';
        if ($refund['code'] == 200 && !empty($refund['body']['id'])) {
            $status = in_array($refund['body']['status'] ?? '', ['processed', 'failed'], true) ? $refund['body']['status'] : 'pending';
            $this->db->set('refund_id', $refund['body']['id']);
        } elseif ($refund['code'] == 400) {
            $status = 'failed';
        }
        if ($status === 'failed') {
            error_log('[ONLINE_REFUND] The refund for payment row ' . $row['id'] . ' failed. Check it in the Razorpay dashboard.');
        }
        $this->db->set('refund_status', $status)->where('id', $row['id'])->update(self::TABLE);
        return $status;
    }

    private function owner_columns($owner)
    {
        return [
            'user_type' => (string) $owner['user_type'],
            'user_id' => (int) $owner['user_id'],
            'purpose' => (string) $owner['purpose'],
            'amount_paise' => (int) $owner['amount_paise'],
            'reference' => hash('sha256', json_encode($owner['reference'])),
        ];
    }

    private function matches($payment, $row, $payment_id)
    {
        return ($payment['id'] ?? '') === $payment_id
            && ($payment['order_id'] ?? '') === $row['order_id']
            && (int) ($payment['amount'] ?? 0) === (int) $row['amount_paise']
            && ($payment['currency'] ?? '') === 'INR';
    }

    private function answer($result, $message, $id = null, $booking_id = null)
    {
        return ['result' => $result, 'message' => $message, 'id' => $id, 'booking_id' => $booking_id];
    }

    // code 0 means that Razorpay did not answer
    private function call($method, $path, $body = null, $idempotency_key = null)
    {
        $headers = ['Content-Type: application/json'];
        if ($idempotency_key !== null) {
            $headers[] = 'X-Refund-Idempotency: ' . $idempotency_key;
        }
        $ch = curl_init($this->settings['api_url'] . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_USERPWD => $this->settings['key_id'] . ':' . $this->settings['key_secret'],
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $reply = curl_exec($ch);
        $code = $reply === false ? 0 : (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string) $reply, true);
        return ['code' => $code === 200 && !is_array($decoded) ? 0 : $code, 'body' => is_array($decoded) ? $decoded : []];
    }
}
