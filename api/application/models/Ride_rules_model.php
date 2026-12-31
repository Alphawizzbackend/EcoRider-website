<?php

defined('BASEPATH') or exit('No direct script access allowed');

// The rules that decide whether a driver may take a ride, kept in one place for the API.
class Ride_rules_model extends CI_Model
{
    // A new ride is not announced to drivers farther away than this. The position in the app can be old, so it is generous.
    const NOTIFY_KM = 100;

    // Customers book for "now", so a ride can still be accepted for this long after its pickup time.
    const ACCEPT_GRACE_MINUTES = 10;

    // Automatic cancellation leaves every booking created before this time alone.
    // Set it to the moment the job is switched on for a database; empty switches the job off.
    const AUTO_CANCEL_CREATED_FROM = '2026-12-28 12:50:00';

    // Still waiting for a driver.
    const OPEN_REQUEST_SQL = "(b.accept_reject = 0 AND b.status = 'Processing' AND IFNULL(b.assigned_for, '') IN ('', '0') AND IFNULL(b.driver_id, '') IN ('', '0'))";

    // Approving a rejected profile sets profile_status to 1 but leaves reject at 1.
    const REJECTED_SQL = "(IFNULL(d.profile_status, 0) = 2 OR (IFNULL(d.reject, 0) = 1 AND IFNULL(d.profile_status, 0) <> 1))";

    // The last valid day is the expiry date itself, in India. A profile without a date is not refused.
    const LICENCE_EXPIRED_SQL = "(d.driving_expire > '1900-01-01' AND d.driving_expire < DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+05:30')))";

    // Value of driver_details.is_verified after a driver has renewed an expired licence. The date is only what the driver
    // typed: the driver gets rides again when the office has compared it with the photo ("Is Verified" in the panel).
    const LICENCE_TO_CHECK = 2;

    // Accepted or started, and not yet finished or cancelled.
    const ACTIVE_RIDE_SQL = "(b.accept_reject IN (1, 6) AND b.status NOT IN ('Cancelled', 'complete'))";

    // A booking that keeps the account of its customer open. Not open are older cancelled bookings, which have only the
    // state 4, and cash requests of past days: no driver can accept them any more. admin/delete in the panel uses the same rule.
    const OPEN_BOOKING_SQL = "(b.status NOT IN ('Cancelled', 'complete') AND IFNULL(b.accept_reject, 0) NOT IN (3, 4)
        AND NOT (IFNULL(b.accept_reject, 0) IN (0, 5) AND TRIM(IFNULL(b.payment_media, '')) = 'Cash' AND IFNULL(b.pickup_date, '9999-12-31') < CURDATE()))";

    // Whether the licence ends before this day. A profile without a date is not refused.
    public function licence_ends_before($driving_expire, $day)
    {
        return $driving_expire > '1900-01-01' && $driving_expire < (string) $day;
    }

    public function pickup_has_passed($pickup_date, $pickup_time)
    {
        $pickup = $this->timestamp($pickup_date, $pickup_time);
        return $pickup !== false && time() > $pickup + self::ACCEPT_GRACE_MINUTES * 60;
    }

    // Whole minutes since the booked end of the ride, 0 before it or when it is unreadable. The driver is paid for these,
    // so they never come from the request.
    public function overtime_minutes($drop_date, $drop_time)
    {
        $end = $this->timestamp($drop_date, $drop_time);
        return $end === false ? 0 : max(0, (int) floor((time() - $end) / 60));
    }

    // A driver can be late, so the OTP to start the ride stays valid for this long after the booked end.
    const START_OTP_GRACE_MINUTES = 120;

    public function start_otp_expired($drop_date, $drop_time)
    {
        $end = $this->timestamp($drop_date, $drop_time);
        return $end !== false && time() > $end + self::START_OTP_GRACE_MINUTES * 60;
    }

    // False when the date or time is missing or unreadable
    private function timestamp($date, $time)
    {
        $date = trim((string) $date);
        $time = trim((string) $time);
        if ($date === '' || $time === '') {
            return false;
        }
        $timestamp = strtotime($date . ' ' . $time . ' Asia/Kolkata');
        return $timestamp > 0 ? $timestamp : false;
    }

    // Cancels the requests that no driver accepted in time. Only called by the Auto_cancel command.
    public function cancel_expired_requests()
    {
        $report = ['cancelled' => [], 'waiting' => [], 'historical' => [], 'unreadable' => []];
        $created_from = strtotime(self::AUTO_CANCEL_CREATED_FROM . ' Asia/Kolkata');

        $requests = $this->db->query(
            "SELECT b.id, b.created_date, b.booking_time, b.pickup_date, b.pickup_time FROM bookingdetails b WHERE " . self::OPEN_REQUEST_SQL . " ORDER BY b.id"
        )->result_array();
        foreach ($requests as $request) {
            $created = $this->timestamp($request['created_date'], $request['booking_time']);
            if (self::AUTO_CANCEL_CREATED_FROM === '' || $created === false || $created < $created_from) {
                $report['historical'][] = $request['id'];
            } elseif ($this->timestamp($request['pickup_date'], $request['pickup_time']) === false) {
                $report['unreadable'][] = $request['id'];
            } elseif (!$this->pickup_has_passed($request['pickup_date'], $request['pickup_time'])) {
                $report['waiting'][] = $request['id'];
            } else {
                $booking = $this->cancel_expired_request($request['id']);
                if ($booking) {
                    $report['cancelled'][] = $booking;
                }
            }
        }
        return $report;
    }

    // Returns the booking when it was cancelled, null when it was left as it is
    private function cancel_expired_request($booking_id)
    {
        $this->db->trans_begin();
        // The lock makes a driver who accepts at this moment wait, or shows us that they were first
        $booking = $this->db->query(
            "SELECT b.* FROM bookingdetails b WHERE b.id = ? AND " . self::OPEN_REQUEST_SQL . " FOR UPDATE",
            [$booking_id]
        )->row_array();
        if (empty($booking) || !$this->pickup_has_passed($booking['pickup_date'], $booking['pickup_time'])) {
            $this->db->trans_rollback();
            return null;
        }

        $this->db->where('id', $booking_id)->update('bookingdetails', ['accept_reject' => '4', 'status' => 'Cancelled']);
        $this->load->model('promo_model');
        $this->promo_model->release($booking);
        if (!empty($booking['is_wallet_used']) && (float) $booking['wallet_amount_used'] > 0) {
            $this->refund_to_wallet($booking);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return null;
        }
        $this->db->trans_commit();
        return $booking;
    }

    // Only for money that was paid from the wallet
    private function refund_to_wallet($booking)
    {
        $amount = (float) $booking['wallet_amount_used'];
        $now = date('Y-m-d H:i:s');
        $user = $this->db->query("SELECT wallet_amount FROM userdetails WHERE id = ? FOR UPDATE", [$booking['user_id']])->row_array();
        $before = (float) ($user['wallet_amount'] ?? 0);

        $this->db->query("UPDATE userdetails SET wallet_amount = IFNULL(wallet_amount, 0) + ? WHERE id = ?", [$amount, $booking['user_id']]);
        $this->db->insert('wallet_transactions_log', [
            'user_id' => $booking['user_id'],
            'transaction_type' => 'credit',
            'amount' => $amount,
            'description' => 'Auto Cancellation Refund - No Driver Accepted - Booking ID: ' . $booking['id'],
            'wallet_balance_before' => $before,
            'wallet_balance_after' => $before + $amount,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->db->insert('user_wallet_transactions', [
            'user_id' => $booking['user_id'],
            'amount' => $amount,
            'transaction_id' => 'auto_cancel_refund Trip-id-' . $booking['id'],
            'sign' => '+',
            'created_at' => $now,
        ]);
    }

    // Accepts the ride for the driver. Returns '' on success, otherwise the message for the driver.
    public function claim_ride($booking_id, $driver_id)
    {
        $booking_id = (int) $booking_id;
        $driver_id = (int) $driver_id;

        $this->db->trans_begin();
        $problem = $this->try_claim($booking_id, $driver_id);
        if ($problem !== '' || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return $problem !== '' ? $problem : 'Server Error';
        }
        $this->db->trans_commit();
        return '';
    }

    private function try_claim($booking_id, $driver_id)
    {
        // The lock makes two accepts by the same driver wait for each other
        $driver = $this->db->query(
            "SELECT d.is_active, d.is_block, d.is_verified, d.driving_expire, " . self::LICENCE_EXPIRED_SQL . " AS licence_expired, " . self::REJECTED_SQL . " AS rejected FROM driver_details d WHERE d.id = ? FOR UPDATE",
            [$driver_id]
        )->row_array();
        if (empty($driver)) {
            return 'Driver not found';
        }
        if ($driver['is_active'] != 1 || $driver['is_block'] == 1) {
            return 'Your account is not active. Please contact support.';
        }
        if ($driver['rejected'] == 1) {
            return 'Your profile has been rejected. Please contact support.';
        }
        if ($driver['licence_expired'] == 1) {
            return 'Your driving licence has expired. Please update it in your profile or contact support.';
        }
        if ($driver['is_verified'] == self::LICENCE_TO_CHECK) {
            return 'Our office is checking your new driving licence. You can accept rides after that.';
        }

        $active = $this->db->query(
            "SELECT b.id FROM bookingdetails b WHERE b.assigned_for = ? AND " . self::ACTIVE_RIDE_SQL . " LIMIT 1",
            [(string) $driver_id]
        )->row_array();
        if (!empty($active)) {
            return 'Please complete your current ride (Booking ID ' . $active['id'] . ') before accepting another one.';
        }

        $booking = $this->db->query("SELECT pickup_date, pickup_time, drop_date, status FROM bookingdetails WHERE id = ?", [$booking_id])->row_array();
        if (empty($booking) || $booking['status'] == 'Cancelled') {
            return 'Ride Cancel';
        }
        if ($this->pickup_has_passed($booking['pickup_date'], $booking['pickup_time'])) {
            return 'This ride request has expired';
        }
        if ($this->licence_ends_before($driver['driving_expire'], $booking['drop_date'])) {
            return 'Your driving licence expires before the end of this ride. Please update it in your profile or contact support.';
        }

        $this->db->query(
            "UPDATE bookingdetails SET accept_reject = 1, assigned_for = ?, driver_id = ?, date_added = ?
            WHERE id = ? AND accept_reject IN (0, 5) AND status NOT IN ('Cancelled', 'complete')",
            [$driver_id, $driver_id, date('Y-m-d H:i:s'), $booking_id]
        );
        // Another driver may have accepted a moment earlier
        return $this->db->affected_rows() > 0 ? '' : 'Ride Accept Another Driver';
    }

    // Online drivers who may take a new ride and have not been told about this booking yet
    public function drivers_to_notify($booking_id)
    {
        $drivers = $this->db->query(
            "SELECT d.* FROM driver_details d
            WHERE d.is_active = 1 AND IFNULL(d.is_block, 0) <> 1 AND d.online_ofline = 1 AND NOT " . self::REJECTED_SQL . "
            AND NOT IFNULL(" . self::LICENCE_EXPIRED_SQL . ", 0) AND d.is_verified <> " . self::LICENCE_TO_CHECK . "
            AND NOT EXISTS (SELECT 1 FROM bookingdetails b WHERE b.assigned_for = d.id AND " . self::ACTIVE_RIDE_SQL . ")
            AND NOT EXISTS (SELECT 1 FROM notification_message n WHERE n.booking_id = ? AND n.driver_id = d.id)
            ORDER BY d.id DESC",
            [(int) $booking_id]
        )->result_array();

        $ride = $this->db->query('SELECT latitude, longitude, drop_date FROM bookingdetails WHERE id = ?', [(int) $booking_id])->row();
        $limit = max(self::NOTIFY_KM, (float) $this->db->query('SELECT radius FROM settings ORDER BY id DESC LIMIT 1')->row('radius'));
        return array_values(array_filter($drivers, function ($driver) use ($ride, $limit) {
            if ($ride && $this->licence_ends_before($driver['driving_expire'], $ride->drop_date)) {
                return false;
            }
            $km = $ride ? $this->distance_km($ride->latitude, $ride->longitude, $driver['latitude'], $driver['longitude']) : null;
            return $km === null || $km <= $limit; // an unknown position is no reason to leave a driver out
        }));
    }

    /** Null when one of the two positions is missing or impossible. */
    private function distance_km($lat1, $lng1, $lat2, $lng2)
    {
        foreach ([$lat1, $lng1, $lat2, $lng2] as $value) {
            if (!is_numeric($value)) {
                return null;
            }
        }
        if (max(abs($lat1), abs($lat2)) > 90 || max(abs($lng1), abs($lng2)) > 180 || ($lat1 == 0 && $lng1 == 0) || ($lat2 == 0 && $lng2 == 0)) {
            return null;
        }
        $a = pow(sin(deg2rad($lat2 - $lat1) / 2), 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * pow(sin(deg2rad($lng2 - $lng1) / 2), 2);
        return 6371 * 2 * asin(min(1, sqrt($a)));
    }

    // What the driver of an accepted ride gets: the customer's name, picture and phone number, but nothing else about them.
    public function hide_customer_private($rows)
    {
        return array_map(function ($row) {
            $phone = array_intersect_key($row, array_flip(['mobile', 'user_number', 'phone', 'driver_contact']));
            return $phone + $this->hide_customer_contact($row);
        }, $rows);
    }

    // Blanks the customer's private details. The keys stay, so older app versions keep working.
    public function hide_customer_contact($row)
    {
        $private = [
            'mobile', 'user_number', 'email', 'phone', 'dob', 'anniversary_date', 'address', 'pickupadd', 'home_address',
            'emergency_contact1', 'emergency_contact2', 'emergency_contact1_email', 'emergency_contact2_email',
            'license_number', 'license_front_image', 'license_back_image', 'rc_number', 'device_id', 'user_gcm_code',
            'bank_name', 'account_number', 'ifsc_code', 'upi_id', 'wallet_amount', 'driver_contact', 'date_of_birth',
        ];
        foreach ($private as $key) {
            if (array_key_exists($key, $row)) {
                $row[$key] = '';
            }
        }
        return $row;
    }
}
