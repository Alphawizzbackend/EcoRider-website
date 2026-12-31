<?php

defined('BASEPATH') or exit('No direct script access allowed');

// The rules for promo codes, kept in one place: the list, "Apply", the fare check and the booking use the same ones.
// A code counts as used when a booking with it is saved, and becomes free again when that booking is cancelled.
class Promo_model extends CI_Model
{
    // Codes this customer can use now. The admin panel stores "all" for codes that are open to every customer.
    public function available($user_id)
    {
        $today = $this->today();
        $codes = $this->db->query(
            "SELECT p.* FROM promocode p WHERE p.status = 1 AND p.startdate <= ? AND p.enddate >= ?
            AND p.used_count + 0 < p.no_users + 0
            AND (FIND_IN_SET(?, REPLACE(p.user_id, ' ', '')) > 0 OR FIND_IN_SET('all', REPLACE(p.user_id, ' ', '')) > 0)
            ORDER BY p.enddate, p.id",
            [$today, $today, (string) (int) $user_id]
        )->result_array();
        return array_values(array_filter($codes, function ($promo) use ($user_id) {
            return !$this->used_by($promo, $user_id);
        }));
    }

    // Each customer can use a code once. A cancelled booking gives it back.
    public function used_by($promo, $user_id)
    {
        return $this->db->query(
            "SELECT 1 FROM bookingdetails WHERE user_id = ? AND promo_code = LEFT(?, 50) AND status <> 'Cancelled' AND IFNULL(accept_reject, 0) <> 4 AND created_date BETWEEN ? AND ? LIMIT 1",
            [(int) $user_id, trim((string) $promo['promocode']), $promo['startdate'], $promo['enddate']]
        )->num_rows() > 0;
    }

    // Codes start and end at midnight in India, whatever the time zone of the server
    private function today()
    {
        return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
    }

    // The running row for a code, whatever its usage or customers; null when there is none
    public function running($code)
    {
        $today = $this->today();
        return $this->db->query(
            "SELECT * FROM promocode WHERE promocode = ? AND status = 1 AND startdate <= ? AND enddate >= ? ORDER BY (used_count + 0 < no_users + 0) DESC, id DESC LIMIT 1",
            [trim((string) $code), $today, $today]
        )->row_array();
    }

    // Why this customer cannot use the code for this fare, or '' when it is fine
    public function problem($promo, $user_id, $fare, $check_usage = true)
    {
        if (empty($promo)) {
            return 'Invalid or expired promo code.';
        }
        $customers = array_map('trim', explode(',', (string) $promo['user_id']));
        if (!in_array('all', $customers, true) && !in_array((string) (int) $user_id, $customers, true)) {
            return 'This promo code is not available for your account.';
        }
        if ($check_usage && (int) $promo['used_count'] >= (int) $promo['no_users']) {
            return 'Promo code usage limit reached.';
        }
        if ($check_usage && $this->used_by($promo, $user_id)) {
            return 'You have already used this promo code.';
        }
        if ((float) $promo['min_order_amount'] > $fare) {
            return 'Not applicable. Minimum order amount is ' . $promo['min_order_amount'];
        }
        if ($promo['type'] == 'Percentage' && (float) $promo['max_order_amount'] > 0 && (float) $promo['max_order_amount'] < $fare) {
            return 'Max applicable order amount is ' . $promo['max_order_amount'];
        }
        $discount = $this->discount($promo, $fare);
        if ($discount <= 0 || $discount > $fare) {
            return 'Not applicable. Order amount must be greater than discount amount.';
        }
        return '';
    }

    public function discount($promo, $fare)
    {
        return round($promo['type'] == 'Percentage' ? $fare * (float) $promo['amount'] / 100 : (float) $promo['amount'], 2);
    }

    // Finds the code that turns our fare into the total the app sent. Older app versions do not send the code.
    public function match($total, $fare, $user_id, $code, $check_usage)
    {
        $code = trim((string) $code);
        $promos = $code !== '' ? [$this->running($code)] : $this->candidates();
        foreach ($promos as $promo) {
            if ($this->problem($promo, $user_id, $fare, $check_usage) === '' && abs($total - ($fare - $this->discount($promo, $fare))) <= 1) {
                return $promo;
            }
        }
        return null;
    }

    private function candidates()
    {
        $today = $this->today();
        return $this->db->where('status', 1)->where('startdate <=', $today)->where('enddate >=', $today)->order_by('id')->get('promocode')->result_array();
    }

    // Counts one use. Two customers can never both get the last one. A paid booking is always counted.
    public function take($promo_id, $already_paid = false)
    {
        $this->db->query(
            "UPDATE promocode SET used_count = used_count + 1 WHERE id = ?" . ($already_paid ? '' : " AND status = 1 AND used_count + 0 < no_users + 0"),
            [(int) $promo_id]
        );
        return $this->db->affected_rows() > 0;
    }

    // Call once, when a booking changes to cancelled
    public function release($booking)
    {
        $code = trim((string) ($booking['promo_code'] ?? ''));
        if ($code === '') {
            return;
        }
        $this->db->query(
            "UPDATE promocode SET used_count = used_count - 1 WHERE LEFT(promocode, 50) = ? AND used_count + 0 > 0
            ORDER BY (? BETWEEN startdate AND enddate) DESC, id DESC LIMIT 1",
            [$code, (string) $booking['created_date']]
        );
    }
}
