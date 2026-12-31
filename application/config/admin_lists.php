<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/*
 * The admin panel lists (see libraries/Admin_list.php).
 *
 * Only this file decides about tables, columns and conditions. Values from the URL are bound.
 * filters: search (columns), id (column), from / to (date column),
 *          select with "lookup" (id + label from the database, compared with column)
 *          or select with options: value => array(label, condition)
 * totals:  sums for all matching rows, not only for the shown page
 */

get_instance()->load->helper('booking_state');

$state = booking_state_sql('b');
$booking_states = array(
    'pending' => array('Pending', "$state = 'pending'"),
    'start' => array('Ongoing', "$state = 'ongoing'"),
    'complete' => array('Completed', "$state = 'completed'"),
    'cancel' => array('Cancelled (all)', "$state = 'cancelled'"),
    'user_cancel' => array('Cancelled by customer / expired', "$state = 'cancelled' AND b.accept_reject = 4"),
    'driver_cancel' => array('Cancelled by driver', "$state = 'cancelled' AND b.accept_reject = 5"),
    'disputed' => array('Needs review (status conflict)', "$state = 'disputed'"),
    'all' => array('All bookings', ''),
);
$method = "LOWER(TRIM(b.payment_media))";
$booking_filters = array(
    'q' => array('type' => 'search', 'label' => 'Booking ID, customer, driver, phone or address', 'columns' => array('b.id', 'u.username', 'u.mobile', 'd.user_name', 'd.phone', 'b.pickup_address', 'b.drop_address')),
    'accept_reject' => array('type' => 'select', 'label' => 'Status', 'options' => $booking_states),
    'day' => array('type' => 'select', 'label' => 'Day', 'options' => array('today' => array('Today', 'b.created_date = CURDATE()'))),
    'from' => array('type' => 'from', 'label' => 'Booked from', 'column' => 'b.created_date'),
    'to' => array('type' => 'to', 'label' => 'Booked to', 'column' => 'b.created_date'),
    'ride_from' => array('type' => 'from', 'pair' => 'ride', 'label' => 'Ride day from', 'column' => 'b.pickup_date'),
    'ride_to' => array('type' => 'to', 'pair' => 'ride', 'label' => 'Ride day to', 'column' => 'b.pickup_date'),
    'driver' => array('type' => 'id', 'label' => 'Driver ID', 'column' => 'COALESCE(NULLIF(b.assigned_for, \'\'), b.driver_id)'),
    'customer' => array('type' => 'id', 'label' => 'Customer ID', 'column' => 'b.user_id'),
    'city' => array('type' => 'select', 'label' => 'City', 'column' => 'LOWER(TRIM(b.city_name))', 'lookup' => "SELECT DISTINCT LOWER(TRIM(city_name)) AS id, TRIM(city_name) AS label FROM bookingdetails WHERE TRIM(city_name) <> '' GROUP BY LOWER(TRIM(city_name)) ORDER BY label"),
    'vehicle' => array('type' => 'select', 'label' => 'Vehicle', 'column' => 'cm.car_model', 'lookup' => 'SELECT DISTINCT car_model AS id, car_model AS label FROM car_model ORDER BY car_model'),
    'trip' => array('type' => 'select', 'label' => 'Trip type', 'column' => 'tt.id', 'lookup' => 'SELECT id, type AS label FROM trip_types ORDER BY id'),
    'payment' => array('type' => 'select', 'label' => 'Payment method', 'options' => array(
        'cash' => array('Cash', "$method = 'cash'"),
        'online' => array('Online (Razorpay)', "$method = 'razorpay'"),
        'wallet' => array('Wallet', "$method = 'wallet'"),
    )),
);
$booking_from = "bookingdetails b
    LEFT JOIN userdetails u ON u.id = b.user_id
    LEFT JOIN driver_details d ON d.id = COALESCE(NULLIF(b.assigned_for, ''), b.driver_id)
    LEFT JOIN car_model cm ON cm.id = b.vehicle_id
    LEFT JOIN trip_types tt ON tt.id = b.trip_id";
$booking_select = "b.*, b.id AS b_id, u.username, u.mobile, cm.car_model, tt.type AS trip_name, d.user_name AS driver_name,
    COALESCE(NULLIF(b.assigned_for, ''), b.driver_id) AS ride_driver_id, $state AS state,
    ROUND(COALESCE(b.amount, 0) - COALESCE(b.admin_commision, 0) - COALESCE(b.gst_amount, 0), 2) AS driver_net";
$booking_sort = array(
    'newest' => array('Newest first', 'b.id DESC'),
    'oldest' => array('Oldest first', 'b.id ASC'),
    'amount_high' => array('Highest amount', 'b.amount DESC, b.id DESC'),
    'amount_low' => array('Lowest amount', 'b.amount ASC, b.id DESC'),
);

// The same rule as in api/application/models/Ride_rules_model.php: the last valid day is the expiry date itself, in India
$india_today = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+05:30'))";
$licence_expired = "d.driving_expire > '1900-01-01' AND d.driving_expire < $india_today";
$driver_columns = "d.id, d.id AS driver_id, d.user_name, d.phone, d.email, d.gender, d.dob, d.city, d.referral_code, d.wallet_amount, d.user_status,
    d.is_active, d.is_verified, d.is_block, d.online_ofline, d.reject, d.created_at, d.driving_expire, ($licence_expired) AS licence_expired,
    IF(d.is_active = 1, 'Active', 'Inactive') AS active_label, IF(d.is_verified = 1, 'Verified', IF(d.is_verified = 2, 'New licence to check', 'Unverified')) AS verified_label,
    IF(d.online_ofline = 1, 'Online', 'Offline') AS online_label";
$driver_filters = array(
    'q' => array('type' => 'search', 'label' => 'ID, name, phone, email or referral code', 'columns' => array('d.id', 'd.user_name', 'd.phone', 'd.email', 'd.referral_code')),
    'online' => array('type' => 'select', 'label' => 'Availability', 'options' => array('1' => array('Online', 'd.online_ofline = 1'), '2' => array('Offline', 'd.online_ofline IS NULL OR d.online_ofline <> 1'))),
    'active' => array('type' => 'select', 'label' => 'Account', 'options' => array('1' => array('Active', 'd.is_active = 1'), '0' => array('Inactive', 'd.is_active IS NULL OR d.is_active <> 1'))),
    'verified' => array('type' => 'select', 'label' => 'Verification', 'options' => array('1' => array('Verified', 'd.is_verified = 1'), '0' => array('Unverified', 'd.is_verified IS NULL OR d.is_verified <> 1'))),
    'licence' => array('type' => 'select', 'label' => 'Licence', 'options' => array(
        'expired' => array('Expired', $licence_expired),
        'check' => array('New, to check', 'd.is_verified = 2'),
        'soon' => array('Expires within 30 days', "d.driving_expire >= $india_today AND d.driving_expire <= $india_today + INTERVAL 30 DAY"),
        'valid' => array('Valid', "d.driving_expire >= $india_today"),
        'none' => array('No date', "d.driving_expire IS NULL OR d.driving_expire <= '1900-01-01'"),
    )),
    'city' => array('type' => 'select', 'label' => 'City', 'column' => 'LOWER(TRIM(d.city))', 'lookup' => "SELECT LOWER(TRIM(city)) AS id, UPPER(TRIM(city)) AS label FROM driver_details WHERE TRIM(city) <> '' GROUP BY LOWER(TRIM(city)) ORDER BY label"),
    'from' => array('type' => 'from', 'label' => 'Joined from', 'column' => 'd.created_at'),
    'to' => array('type' => 'to', 'label' => 'Joined to', 'column' => 'd.created_at'),
);
$driver_sort = array(
    'newest' => array('Newest first', 'd.id DESC'),
    'oldest' => array('Oldest first', 'd.id ASC'),
    'name' => array('Name A-Z', 'd.user_name ASC, d.id DESC'),
    'wallet_high' => array('Highest wallet balance', 'CAST(d.wallet_amount AS DECIMAL(14,2)) DESC, d.id DESC'),
    'wallet_low' => array('Lowest wallet balance', 'CAST(d.wallet_amount AS DECIMAL(14,2)) ASC, d.id DESC'),
);
$driver_export = array('Driver ID' => 'id', 'Name' => 'user_name', 'Phone' => 'phone', 'Email' => 'email', 'Gender' => 'gender', 'Date of birth' => 'dob', 'City' => 'city',
    'Referral code' => 'referral_code', 'Wallet balance' => 'wallet_amount', 'Account' => 'active_label', 'Verification' => 'verified_label', 'Licence expiry' => 'driving_expire', 'Availability' => 'online_label', 'Joined' => 'created_at');

$config['users'] = array(
    'title' => 'Customers',
    'select' => 'u.id, u.username, u.mobile, u.email, u.gender, u.referral_code, u.wallet_amount, u.user_image, u.is_active, c.name AS city_name',
    'from' => 'userdetails u LEFT JOIN city c ON c.id = u.city_id',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'ID, name, mobile, email or referral code', 'columns' => array('u.id', 'u.username', 'u.mobile', 'u.email', 'u.referral_code')),
        'gender' => array('type' => 'select', 'label' => 'Gender', 'options' => array(
            'male' => array('Male', "LOWER(TRIM(u.gender)) = 'male'"),
            'female' => array('Female', "LOWER(TRIM(u.gender)) = 'female'"),
            'other' => array('Other', "LOWER(TRIM(u.gender)) IN ('other', 'others')"),
            'none' => array('Not given', "u.gender IS NULL OR TRIM(u.gender) IN ('', 'null')"),
        )),
        'city' => array('type' => 'select', 'label' => 'City', 'column' => 'c.name', 'lookup' => 'SELECT DISTINCT name AS id, name AS label FROM city ORDER BY name'),
        'wallet' => array('type' => 'select', 'label' => 'Wallet', 'options' => array('1' => array('With balance', 'u.wallet_amount > 0'), '0' => array('Empty', 'u.wallet_amount IS NULL OR u.wallet_amount <= 0'))),
    ),
    'sort' => array(
        'newest' => array('Newest first', 'u.id DESC'),
        'oldest' => array('Oldest first', 'u.id ASC'),
        'name' => array('Name A-Z', 'u.username ASC, u.id DESC'),
        'wallet_high' => array('Highest wallet balance', 'u.wallet_amount DESC, u.id DESC'),
    ),
    'export' => array('Customer ID' => 'id', 'Name' => 'username', 'Mobile' => 'mobile', 'Email' => 'email', 'Gender' => 'gender', 'City' => 'city_name', 'Referral code' => 'referral_code', 'Wallet points' => 'wallet_amount'),
);

$config['drivers'] = array(
    'title' => 'Drivers',
    'select' => $driver_columns,
    'from' => 'driver_details d',
    // "reject" is empty for drivers which were never reviewed: they were missing in every list
    'where' => '(d.reject IS NULL OR d.reject <> 1)',
    'filters' => $driver_filters,
    'sort' => $driver_sort,
    'export' => $driver_export,
);
$config['rejected_drivers'] = array('title' => 'Rejected drivers', 'where' => 'd.reject = 1') + $config['drivers'];
$config['online_drivers'] = array('title' => 'Online drivers', 'where' => '(d.reject IS NULL OR d.reject <> 1) AND d.online_ofline = 1',
    'filters' => array_diff_key($driver_filters, array('online' => 1))) + $config['drivers'];

$config['bookings'] = array(
    'title' => 'Bookings',
    'select' => $booking_select,
    'from' => $booking_from,
    'filters' => $booking_filters,
    'sort' => $booking_sort,
    'export' => array('Booking ID' => 'b_id', 'Customer ID' => 'user_id', 'Customer' => 'username', 'Mobile' => 'mobile', 'Driver ID' => 'ride_driver_id', 'Driver' => 'driver_name',
        'Pickup' => 'pickup_address', 'Drop' => 'drop_address', 'City' => 'city_name', 'Vehicle' => 'car_model', 'Trip type' => 'trip_name', 'Base fare' => 'base_fare', 'GST' => 'gst_amount',
        'Commission' => 'admin_commision', 'Night charge' => 'night_charge', 'Total amount' => 'amount', 'Payment method' => 'payment_media', 'State' => 'state', 'Reason' => 'reason', 'Booked on' => 'created_date',
        'Pickup date' => 'pickup_date', 'Pickup time' => 'pickup_time', 'Drop date' => 'drop_date', 'Drop time' => 'drop_time'),
);

$config['commission'] = array(
    'title' => 'Admin commission',
    // the booking keeps the amounts calculated when it was made: only a completed ride has earned them
    'select' => $booking_select . ",
    IF($state = 'completed', COALESCE(b.admin_commision, 0), 0) AS earned_commission,
    IF($state = 'completed', COALESCE(b.gst_amount, 0), 0) AS earned_gst,
    IF($state = 'completed', ROUND(COALESCE(b.amount, 0) - COALESCE(b.admin_commision, 0) - COALESCE(b.gst_amount, 0), 2), 0) AS earned_driver_net",
    'totals' => array('Bookings' => 'COUNT(*)', 'Gross fare (all listed bookings)' => 'COALESCE(SUM(b.amount), 0)',
        'Commission earned (completed)' => "COALESCE(SUM(IF($state = 'completed', b.admin_commision, 0)), 0)", 'GST (completed)' => "COALESCE(SUM(IF($state = 'completed', b.gst_amount, 0)), 0)"),
    'export' => array('Booking ID' => 'b_id', 'Driver ID' => 'ride_driver_id', 'Driver' => 'driver_name', 'Customer' => 'username', 'City' => 'city_name', 'Base fare' => 'base_fare', 'Night charge' => 'night_charge',
        'Gross fare' => 'amount', 'Commission earned' => 'earned_commission', 'GST earned' => 'earned_gst', 'Driver net earned' => 'earned_driver_net', 'Payment method' => 'payment_media', 'State' => 'state', 'Booked on' => 'created_date'),
) + $config['bookings'];

$config['referrals'] = array(
    'title' => 'Referral earnings',
    // one row per referral; the names come from the table that belongs to its type
    'select' => "rh.*, IF(rh.type = 'Driver', dr.user_name, ur.username) AS referrer_name, IF(rh.type = 'Driver', dr.phone, ur.mobile) AS referrer_mobile,
        IF(rh.type = 'Driver', df.user_name, uf.username) AS friend_name, IF(rh.type = 'Driver', df.phone, uf.mobile) AS friend_mobile",
    'from' => "referral_history rh
        LEFT JOIN userdetails ur ON rh.type = 'User' AND ur.id = rh.referral_id
        LEFT JOIN userdetails uf ON rh.type = 'User' AND uf.id = rh.friend_id
        LEFT JOIN driver_details dr ON rh.type = 'Driver' AND dr.id = rh.referral_id
        LEFT JOIN driver_details df ON rh.type = 'Driver' AND df.id = rh.friend_id",
    'filters' => array(
        'type' => array('type' => 'select', 'label' => 'Type', 'options' => array('User' => array('User', "rh.type = 'User'"), 'Driver' => array('Driver', "rh.type = 'Driver'"))),
        'q' => array('type' => 'search', 'label' => 'Referrer or friend: name or mobile, ride ID', 'columns' => array('ur.username', 'ur.mobile', 'uf.username', 'uf.mobile', 'dr.user_name', 'dr.phone', 'df.user_name', 'df.phone', 'rh.ride_id')),
        'status' => array('type' => 'select', 'label' => 'Status', 'options' => array('pending' => array('Pending', "rh.status = 'pending'"), 'rewarded' => array('Rewarded', "rh.status = 'rewarded'"))),
        'from' => array('type' => 'from', 'label' => 'From', 'column' => 'rh.created_at'),
        'to' => array('type' => 'to', 'label' => 'To', 'column' => 'rh.created_at'),
    ),
    'totals' => array(
        'Rewarded to referrers' => "COALESCE(SUM(IF(rh.status = 'rewarded', rh.referral_bonus, 0)), 0)",
        'Rewarded to friends' => "COALESCE(SUM(IF(rh.status = 'rewarded', rh.friend_bonus, 0)), 0)",
        'Pending' => "COALESCE(SUM(IF(rh.status = 'pending', COALESCE(rh.referral_bonus, 0) + COALESCE(rh.friend_bonus, 0), 0)), 0)",
    ),
    'sort' => array('newest' => array('Newest first', 'rh.created_at DESC, rh.id DESC'), 'oldest' => array('Oldest first', 'rh.created_at ASC, rh.id ASC')),
    'export' => array('ID' => 'id', 'Type' => 'type', 'Referrer ID' => 'referral_id', 'Referrer' => 'referrer_name', 'Referrer mobile' => 'referrer_mobile', 'Friend ID' => 'friend_id', 'Friend' => 'friend_name',
        'Friend mobile' => 'friend_mobile', 'Ride ID' => 'ride_id', 'Referrer bonus' => 'referral_bonus', 'Friend bonus' => 'friend_bonus', 'Status' => 'status', 'Date' => 'created_at'),
);

$config['withdrawals'] = array(
    'title' => 'Payment requests',
    // accounts are LEFT joined: requests of deleted drivers and customers must stay visible
    'select' => "w.id AS payment_request_id, w.amount, w.status AS withdrawal_status, w.added_date, w.driver_id, w.user_id,
        IF(w.driver_id > 0, 'Driver', 'Customer') AS account_type, IF(w.driver_id > 0, w.driver_id, w.user_id) AS account_id,
        IF(w.driver_id > 0, d.id, u.id) AS found_id,
        IF(w.driver_id > 0, d.user_name, u.username) AS user_name, IF(w.driver_id > 0, d.phone, u.mobile) AS phone,
        IF(w.driver_id > 0, d.wallet_amount, u.wallet_amount) AS wallet_amount,
        IF(w.driver_id > 0, d.bank_name, u.bank_name) AS bank_name, IF(w.driver_id > 0, d.account_number, u.account_number) AS account_number,
        IF(w.driver_id > 0, d.ifsc_code, u.ifsc_code) AS ifsc_code, CASE w.status WHEN 0 THEN 'Pending' WHEN 1 THEN 'Approved' ELSE 'Disapproved' END AS status_label",
    'from' => 'send_widraw w
        LEFT JOIN driver_details d ON w.driver_id > 0 AND d.id = w.driver_id
        LEFT JOIN userdetails u ON (w.driver_id IS NULL OR w.driver_id = 0) AND u.id = w.user_id',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Request ID, name, phone or account number', 'columns' => array('w.id', 'd.user_name', 'd.phone', 'd.account_number', 'u.username', 'u.mobile', 'u.account_number')),
        'status' => array('type' => 'select', 'label' => 'Status', 'options' => array('pending' => array('Pending', 'w.status = 0'), 'approved' => array('Approved', 'w.status = 1'), 'disapproved' => array('Disapproved', 'w.status = 2'))),
        'account' => array('type' => 'select', 'label' => 'Account type', 'options' => array('driver' => array('Driver', 'w.driver_id > 0'), 'customer' => array('Customer', 'w.driver_id IS NULL OR w.driver_id = 0'))),
        'driver' => array('type' => 'id', 'label' => 'Driver ID', 'column' => 'w.driver_id'),
        'from' => array('type' => 'from', 'label' => 'Requested from', 'column' => 'w.added_date'),
        'to' => array('type' => 'to', 'label' => 'Requested to', 'column' => 'w.added_date'),
    ),
    'totals' => array(
        'Pending' => 'COALESCE(SUM(IF(w.status = 0, w.amount, 0)), 0)',
        'Approved' => 'COALESCE(SUM(IF(w.status = 1, w.amount, 0)), 0)',
        'Disapproved' => 'COALESCE(SUM(IF(w.status = 2, w.amount, 0)), 0)',
    ),
    'sort' => array('newest' => array('Newest first', 'w.id DESC'), 'oldest' => array('Oldest first', 'w.id ASC'), 'amount_high' => array('Highest amount', 'w.amount DESC, w.id DESC')),
    'export' => array('Request ID' => 'payment_request_id', 'Account type' => 'account_type', 'Account ID' => 'account_id', 'Name' => 'user_name', 'Phone' => 'phone', 'Bank' => 'bank_name', 'Account number' => 'account_number',
        'IFSC' => 'ifsc_code', 'Amount' => 'amount', 'Status' => 'status_label', 'Requested on' => 'added_date'),
);

/*
 * All money records in one list. "kind" says what a record really is:
 * user_transactions gets a row when a ride is BOOKED, so such a row alone is no proof of a payment.
 */
$text = function ($sql) {
    return "CONVERT($sql USING utf8mb4) COLLATE utf8mb4_unicode_ci";
};
$ut_method = 'LOWER(TRIM(t.payment_mode))';
$gateway_id = "t.transaction_id LIKE 'pay\\_%'";
$ut_kind = "CASE WHEN $ut_method = 'wallet' THEN 'wallet_debit'
    WHEN $gateway_id THEN 'online_payment'
    WHEN $ut_method = 'cash' AND $state = 'completed' THEN 'cash_payment'
    ELSE 'booking_record' END";
$ut_status = "CASE WHEN b.id IS NULL THEN 'Booking not found'
    WHEN $gateway_id AND $state = 'cancelled' THEN 'Paid, booking cancelled'
    WHEN $gateway_id THEN 'Paid (gateway ID recorded)'
    WHEN $ut_method = 'wallet' THEN 'Success'
    WHEN $ut_method <> 'cash' THEN 'Not confirmed'
    WHEN $state = 'completed' THEN 'Ride completed'
    WHEN $state = 'cancelled' THEN 'Not paid, booking cancelled'
    WHEN $state = 'disputed' THEN 'Needs review'
    ELSE 'Payment pending' END";
$wt_kind = "CASE WHEN w.Note LIKE 'Commission%' OR w.Note LIKE 'Deduct Admin%' THEN 'commission'
    WHEN w.Note LIKE 'Withdrawal%' THEN 'withdrawal'
    WHEN w.Note LIKE 'Refer%' OR w.Note LIKE 'Reffer%' THEN 'referral'
    WHEN w.Note LIKE '%refund%' THEN 'refund'
    WHEN w.Note LIKE 'You Have Complete Ride%' OR w.Note LIKE 'You Recieved extra%' THEN 'ride_earning'
    WHEN w.cr_dr LIKE '-%' OR w.sign = '-' THEN 'wallet_debit'
    ELSE 'wallet_credit' END";
$wt_status = "CASE WHEN w.Note LIKE 'Withdrawal%Disapproved%' THEN 'Disapproved, amount returned'
    WHEN w.Note LIKE 'Withdrawal%Approved%' THEN 'Approved'
    WHEN w.Note LIKE 'Withdrawal%' THEN 'Requested'
    WHEN w.status IN ('TXN_SUCCESS', 'success', 'completed', 'Paid') THEN 'Success'
    WHEN w.status IS NULL OR w.status = '' THEN 'Recorded'
    ELSE w.status END";
$kinds = array('booking_record' => 'Booking record (not a payment)', 'online_payment' => 'Online payment', 'cash_payment' => 'Cash payment', 'wallet_credit' => 'Wallet credit', 'wallet_debit' => 'Wallet debit',
    'ride_earning' => 'Ride earning entry', 'commission' => 'Commission deduction', 'refund' => 'Refund', 'withdrawal' => 'Withdrawal', 'referral' => 'Referral credit');
$kind_options = array();
$kind_label = 'CASE x.kind';
foreach ($kinds as $key => $label) {
    $kind_options[$key] = array($label, "x.kind = '$key'");
    $kind_label .= " WHEN '$key' THEN '$label'";
}
$kind_label .= ' END';

$config['transactions'] = array(
    'title' => 'Transaction history',
    'select' => "x.*, $kind_label AS kind_label",
    'from' => "(
        SELECT 'P' AS source, t.id AS row_id, t.created_at AS happened_at, $ut_kind AS kind, 'Customer' AS party_type, t.user_id AS customer_id, " . $text('u.username') . " AS customer_name,
            " . $text('u.mobile') . " AS customer_phone, " . $text('u.email') . " AS customer_email, COALESCE(NULLIF(b.assigned_for, ''), b.driver_id) AS driver_id, " . $text('d.user_name') . " AS driver_name,
            t.booking_id AS booking_id, CAST(t.amount AS DECIMAL(16,2)) AS amount, " . $text('TRIM(t.payment_mode)') . " AS method,
            " . $text("IF(t.transaction_id IS NULL OR TRIM(t.transaction_id) IN ('', 'null'), '', TRIM(t.transaction_id))") . " AS transaction_id, $ut_status AS status, " . $text("''") . " AS note
        FROM user_transactions t
        LEFT JOIN bookingdetails b ON b.id = t.booking_id
        LEFT JOIN userdetails u ON u.id = t.user_id
        LEFT JOIN driver_details d ON d.id = COALESCE(NULLIF(b.assigned_for, ''), b.driver_id)
        UNION ALL
        SELECT 'W', w.wallet_id, COALESCE(NULLIF(LEFT(w.txn_date, 19), ''), TIMESTAMP(w.date_added, COALESCE(w.time, '00:00:00'))), $wt_kind, IF(w.driver_id > 0, 'Driver', 'Customer'),
            NULLIF(w.user_id, 0), " . $text('u.username') . ", " . $text('u.mobile') . ", " . $text('u.email') . ", NULLIF(w.driver_id, 0), " . $text('d.user_name') . ",
            NULLIF(w.booking_id, 0), CAST(COALESCE(NULLIF(w.txn_amount, ''), w.balance, 0) AS DECIMAL(16,2)), " . $text("COALESCE(NULLIF(w.payment_mode, ''), 'Wallet')") . ",
            " . $text("COALESCE(w.txn_id, '')") . ", $wt_status, " . $text("COALESCE(w.Note, '')") . "
        FROM wallet_transaction w
        LEFT JOIN userdetails u ON w.user_id > 0 AND u.id = w.user_id
        LEFT JOIN driver_details d ON w.driver_id > 0 AND d.id = w.driver_id
    ) x",
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Name, phone, email, booking or transaction ID', 'columns' => array('x.customer_name', 'x.customer_phone', 'x.customer_email', 'x.driver_name', 'x.booking_id', 'x.transaction_id')),
        'kind' => array('type' => 'select', 'label' => 'Record type', 'options' => $kind_options),
        'method' => array('type' => 'select', 'label' => 'Method', 'options' => array('cash' => array('Cash', "x.method = 'cash'"), 'online' => array('Online (Razorpay)', "x.method LIKE 'razorpay%' OR x.method = 'online'"), 'wallet' => array('Wallet', "x.method = 'wallet'"))),
        'status' => array('type' => 'select', 'label' => 'Status', 'options' => array(
            'success' => array('Success / paid', "x.status IN ('Success', 'Ride completed', 'Approved') OR x.status LIKE 'Paid%'"),
            'pending' => array('Pending / not confirmed', "x.status IN ('Payment pending', 'Requested', 'Not confirmed')"),
            'cancelled' => array('Cancelled / refused', "x.status LIKE '%cancelled%' OR x.status LIKE 'Disapproved%'"),
            'review' => array('Needs review', "x.status IN ('Needs review', 'Booking not found')"),
        )),
        'party' => array('type' => 'select', 'label' => 'Account', 'options' => array('customer' => array('Customer', "x.party_type = 'Customer'"), 'driver' => array('Driver', "x.party_type = 'Driver'"))),
        'customer' => array('type' => 'id', 'label' => 'Customer ID', 'column' => 'x.customer_id'),
        'driver' => array('type' => 'id', 'label' => 'Driver ID', 'column' => 'x.driver_id'),
        'from' => array('type' => 'from', 'label' => 'From', 'column' => 'x.happened_at'),
        'to' => array('type' => 'to', 'label' => 'To', 'column' => 'x.happened_at'),
    ),
    'sort' => array('newest' => array('Newest first', 'x.happened_at DESC, x.source, x.row_id DESC'), 'oldest' => array('Oldest first', 'x.happened_at ASC, x.source, x.row_id ASC'), 'amount_high' => array('Highest amount', 'x.amount DESC, x.source, x.row_id DESC')),
    'export' => array('Ledger' => 'source', 'Row' => 'row_id', 'Date' => 'happened_at', 'Record type' => 'kind_label', 'Account' => 'party_type', 'Customer ID' => 'customer_id', 'Customer' => 'customer_name', 'Phone' => 'customer_phone', 'Email' => 'customer_email',
        'Driver ID' => 'driver_id', 'Driver' => 'driver_name', 'Booking ID' => 'booking_id', 'Amount' => 'amount', 'Method' => 'method', 'Transaction ID' => 'transaction_id', 'Status' => 'status', 'Note' => 'note'),
);

$config['driver_earnings'] = array(
    'title' => 'Driver earnings',
    'select' => "d.id, d.user_name, d.phone, d.city, CAST(COALESCE(NULLIF(d.wallet_amount, ''), 0) AS DECIMAL(14,2)) AS wallet_balance,
        COALESCE(r.rides, 0) AS rides, COALESCE(r.fare, 0) AS fare, COALESCE(r.commission, 0) AS commission, COALESCE(r.gst, 0) AS gst, COALESCE(r.fare - r.commission - r.gst, 0) AS net,
        COALESCE(r.review_rides, 0) AS review_rides, COALESCE(r.review_fare, 0) AS review_fare, COALESCE(w.pending, 0) AS pending_withdrawals, COALESCE(w.approved, 0) AS approved_withdrawals",
    'from' => "driver_details d
        LEFT JOIN (
            SELECT COALESCE(NULLIF(b.assigned_for, ''), b.driver_id) + 0 AS driver_id, SUM($state = 'completed') AS rides,
                ROUND(SUM(IF($state = 'completed', b.amount, 0)), 2) AS fare, ROUND(SUM(IF($state = 'completed', COALESCE(b.admin_commision, 0), 0)), 2) AS commission,
                ROUND(SUM(IF($state = 'completed', COALESCE(b.gst_amount, 0), 0)), 2) AS gst, SUM($state = 'disputed') AS review_rides, SUM(IF($state = 'disputed', b.amount, 0)) AS review_fare
            FROM bookingdetails b GROUP BY COALESCE(NULLIF(b.assigned_for, ''), b.driver_id) + 0
        ) r ON r.driver_id = d.id
        LEFT JOIN (SELECT driver_id, SUM(IF(status = 0, amount, 0)) AS pending, SUM(IF(status = 1, amount, 0)) AS approved FROM send_widraw WHERE driver_id > 0 GROUP BY driver_id) w ON w.driver_id = d.id",
    'filters' => array(
        'q' => $driver_filters['q'],
        'has' => array('type' => 'select', 'label' => 'Show', 'options' => array('rides' => array('With completed rides', 'r.rides > 0'), 'review' => array('With rides to review', 'r.review_rides > 0'), 'pending' => array('With pending withdrawals', 'w.pending > 0'), 'negative' => array('Negative wallet balance', 'd.wallet_amount + 0 < 0'))),
        'city' => $driver_filters['city'],
        'driver' => array('type' => 'id', 'label' => 'Driver ID', 'column' => 'd.id'),
    ),
    'totals' => array('Completed rides' => 'COALESCE(SUM(r.rides), 0)', 'Gross fare' => 'COALESCE(SUM(r.fare), 0)', 'Commission' => 'COALESCE(SUM(r.commission), 0)', 'GST' => 'COALESCE(SUM(r.gst), 0)', 'Driver net earnings' => 'COALESCE(SUM(r.fare - r.commission - r.gst), 0)'),
    'sort' => array('net' => array('Highest net earnings', 'net DESC, d.id DESC'), 'newest' => array('Newest driver', 'd.id DESC'), 'wallet_low' => array('Lowest wallet balance', 'wallet_balance ASC, d.id DESC'), 'wallet_high' => array('Highest wallet balance', 'wallet_balance DESC, d.id DESC')),
    'export' => array('Driver ID' => 'id', 'Driver' => 'user_name', 'Phone' => 'phone', 'Completed rides' => 'rides', 'Gross fare' => 'fare', 'Commission' => 'commission', 'GST' => 'gst', 'Net earnings' => 'net',
        'Rides to review' => 'review_rides', 'Fare to review' => 'review_fare', 'Wallet balance' => 'wallet_balance', 'Pending withdrawals' => 'pending_withdrawals', 'Paid withdrawals' => 'approved_withdrawals'),
);

$config['reviews'] = array(
    'title' => 'Reviews',
    'select' => "r.id, r.booking_id, r.user_id, r.driver_id, r.rating, r.comment, r.time, u.id AS found_user, u.username AS cust_name, d.id AS found_driver, d.user_name AS driver_name,
        IF(b.id IS NOT NULL AND r.driver_id <> COALESCE(NULLIF(b.assigned_for, ''), b.driver_id) + 0, 1, 0) AS wrong_driver",
    'from' => 'driver_review r LEFT JOIN userdetails u ON u.id = r.user_id LEFT JOIN driver_details d ON d.id = r.driver_id LEFT JOIN bookingdetails b ON b.id = r.booking_id',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Customer, driver, booking ID or comment', 'columns' => array('u.username', 'u.mobile', 'd.user_name', 'd.phone', 'r.booking_id', 'r.comment')),
        'rating' => array('type' => 'select', 'label' => 'Rating', 'options' => array('5' => array('5 stars', 'r.rating + 0 = 5'), '4' => array('4 to 4.9 stars', 'r.rating + 0 >= 4 AND r.rating + 0 < 5'), '3' => array('3 to 3.9 stars', 'r.rating + 0 >= 3 AND r.rating + 0 < 4'), '2' => array('2 to 2.9 stars', 'r.rating + 0 >= 2 AND r.rating + 0 < 3'), '1' => array('Below 2 stars', 'r.rating + 0 < 2'))),
        'comment' => array('type' => 'select', 'label' => 'Written review', 'options' => array('yes' => array('With text', "TRIM(COALESCE(r.comment, '')) <> ''"), 'no' => array('Rating only', "TRIM(COALESCE(r.comment, '')) = ''"))),
        'driver' => array('type' => 'id', 'label' => 'Driver ID', 'column' => 'r.driver_id'),
        'from' => array('type' => 'from', 'label' => 'From', 'column' => 'r.time'),
        'to' => array('type' => 'to', 'label' => 'To', 'column' => 'r.time'),
    ),
    'totals' => array('Reviews' => 'COUNT(*)', 'Average rating' => 'ROUND(COALESCE(AVG(r.rating + 0), 0), 2)'),
    'sort' => array('newest' => array('Newest first', 'r.id DESC'), 'oldest' => array('Oldest first', 'r.id ASC'), 'best' => array('Highest rating', 'r.rating + 0 DESC, r.id DESC'), 'worst' => array('Lowest rating', 'r.rating + 0 ASC, r.id DESC')),
    'export' => array('Review ID' => 'id', 'Booking ID' => 'booking_id', 'Customer ID' => 'user_id', 'Customer' => 'cust_name', 'Driver ID' => 'driver_id', 'Driver' => 'driver_name', 'Rating' => 'rating', 'Review' => 'comment', 'Date' => 'time'),
);

// the shown state comes from the dates and the usage; "status" is only the admin's own on/off switch
$promo_used = "COALESCE(p.used_count, 0) + 0";
$promo_state = "CASE WHEN p.status IS NULL OR p.status <> 1 THEN IF(p.enddate < CURDATE(), 'Expired', 'Inactive')
    WHEN p.enddate < CURDATE() THEN 'Expired' WHEN p.startdate > CURDATE() THEN 'Not started'
    WHEN p.no_users + 0 > 0 AND $promo_used >= p.no_users + 0 THEN 'Used up' ELSE 'Active' END";
$config['promocodes'] = array(
    'title' => 'Promo codes',
    'select' => "p.*, $promo_used AS used, $promo_state AS state,
        IF(p.user_id IS NULL OR p.user_id = '' OR FIND_IN_SET('all', p.user_id) > 0, 'All customers', CONCAT(1 + LENGTH(p.user_id) - LENGTH(REPLACE(p.user_id, ',', '')), ' selected customers')) AS audience",
    'from' => 'promocode p',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Code or message', 'columns' => array('p.promocode', 'p.message')),
        'state' => array('type' => 'select', 'label' => 'Status', 'options' => array('active' => array('Active', "$promo_state = 'Active'"), 'inactive' => array('Inactive', "$promo_state = 'Inactive'"), 'expired' => array('Expired', "$promo_state = 'Expired'"), 'future' => array('Not started', "$promo_state = 'Not started'"), 'used' => array('Used up', "$promo_state = 'Used up'"))),
        'type' => array('type' => 'select', 'label' => 'Type', 'options' => array('fixed' => array('Fixed', "p.type = 'Fixed'"), 'percentage' => array('Percentage', "p.type = 'Percentage'"))),
        'usage' => array('type' => 'select', 'label' => 'Usage', 'options' => array('unused' => array('Never used', "$promo_used = 0"), 'used' => array('Used', "$promo_used > 0"))),
        'from' => array('type' => 'from', 'label' => 'Valid on or after', 'column' => 'p.enddate'),
        'to' => array('type' => 'to', 'label' => 'Valid on or before', 'column' => 'p.startdate'),
    ),
    'sort' => array('newest' => array('Newest first', 'p.id DESC'), 'ending' => array('End date', 'p.enddate DESC, p.id DESC'), 'usage' => array('Most used', "$promo_used DESC, p.id DESC")),
    'export' => array('Code' => 'promocode', 'Message' => 'message', 'Type' => 'type', 'Amount' => 'amount', 'Min booking amount' => 'min_order_amount', 'Max booking amount' => 'max_order_amount', 'Used' => 'used', 'Maximum uses' => 'no_users', 'Audience' => 'audience', 'Start' => 'startdate', 'End' => 'enddate', 'Status' => 'state'),
);

$config['faqs'] = array(
    'title' => 'FAQ',
    'select' => 'f.*',
    'from' => 'need_help f',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Question or answer', 'columns' => array('f.title', 'f.description')),
        'audience' => array('type' => 'select', 'label' => 'Shown to', 'options' => array('user' => array('Customers', "f.audience = 'user'"), 'driver' => array('Drivers', "f.audience = 'driver'"))),
    ),
    'sort' => array('newest' => array('Newest first', 'f.id DESC'), 'oldest' => array('Oldest first', 'f.id ASC')),
    'export' => array('ID' => 'id', 'Shown to' => 'audience', 'Question' => 'title', 'Answer' => 'description'),
);
// Needs the FAQ migration
if (get_instance()->db->field_exists('is_active', 'need_help')) {
    $config['faqs']['filters']['status'] = array('type' => 'select', 'label' => 'Status', 'options' => array('shown' => array('Shown', 'f.is_active = 1'), 'hidden' => array('Hidden', 'f.is_active = 0')));
}

$config['cancel_reasons'] = array(
    'title' => 'Cancel reasons',
    'select' => 'c.*',
    'from' => 'ride_cancel_reason c',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Reason', 'columns' => array('c.reason')),
        'user_type' => array('type' => 'select', 'label' => 'User type', 'options' => array('User' => array('User', "c.user_type = 'User'"), 'Driver' => array('Driver', "c.user_type = 'Driver'"))),
    ),
    'sort' => array('newest' => array('Newest first', 'c.id DESC'), 'oldest' => array('Oldest first', 'c.id ASC')),
    'export' => array('ID' => 'id', 'User type' => 'user_type', 'Reason' => 'reason'),
);

$config['trip_types'] = array(
    'title' => 'Trip types',
    'select' => 't.*',
    'from' => 'trip_types t',
    'filters' => array('q' => array('type' => 'search', 'label' => 'Trip type', 'columns' => array('t.type'))),
    'sort' => array('oldest' => array('Oldest first', 't.id ASC'), 'newest' => array('Newest first', 't.id DESC')),
    'export' => array('ID' => 'id', 'Type' => 'type'),
);

$vehicle_filters = array(
    'q' => array('type' => 'search', 'label' => 'Vehicle name', 'columns' => array('cm.car_model')),
    'trip' => array('type' => 'select', 'label' => 'Trip type', 'column' => 'tt.id', 'lookup' => 'SELECT id, type AS label FROM trip_types ORDER BY id'),
    'transmission' => array('type' => 'select', 'label' => 'Transmission', 'options' => array('manual' => array('Manual', "cm.transmission_type = 'manual'"), 'auto' => array('Auto', "cm.transmission_type = 'auto'"))),
    'status' => array('type' => 'select', 'label' => 'Status', 'options' => array('1' => array('Active', 'cm.status = 1'), '0' => array('Inactive', 'cm.status IS NULL OR cm.status <> 1'))),
);
$config['vehicles'] = array(
    'title' => 'Vehicles',
    'select' => "cm.*, tt.type AS trip_type_name, IF(cm.status = 1, 'Active', 'Inactive') AS status_label",
    'from' => 'car_model cm LEFT JOIN trip_types tt ON tt.id = cm.is_minioutstation',
    'filters' => $vehicle_filters,
    'sort' => array('newest' => array('Newest first', 'cm.id DESC'), 'oldest' => array('Oldest first', 'cm.id ASC'), 'name' => array('Name A-Z', 'cm.car_model ASC, cm.id ASC')),
    'export' => array('ID' => 'id', 'Vehicle' => 'car_model', 'Transmission' => 'transmission_type', 'Trip type' => 'trip_type_name', 'Status' => 'status_label'),
);

$config['cities'] = array(
    'title' => 'Cities and rates',
    'select' => "c.*, cm.car_model, tt.type AS trip_type, tt.id AS trip_type_id, IF(c.status = 1, 'Active', 'Inactive') AS status_label",
    'from' => 'city c LEFT JOIN car_model cm ON cm.id = c.car_model_id LEFT JOIN trip_types tt ON tt.id = cm.is_minioutstation',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'City or vehicle', 'columns' => array('c.name', 'cm.car_model')),
        'city' => array('type' => 'select', 'label' => 'City', 'column' => 'c.name', 'lookup' => 'SELECT DISTINCT name AS id, name AS label FROM city ORDER BY name'),
        'vehicle' => array('type' => 'select', 'label' => 'Vehicle', 'column' => 'cm.car_model', 'lookup' => 'SELECT DISTINCT car_model AS id, car_model AS label FROM car_model ORDER BY car_model'),
        'trip' => $vehicle_filters['trip'],
        'status' => array('type' => 'select', 'label' => 'Status', 'options' => array('1' => array('Active', 'c.status = 1'), '0' => array('Inactive', 'c.status IS NULL OR c.status <> 1'))),
    ),
    'sort' => array('newest' => array('Newest first', 'c.id DESC'), 'name' => array('City A-Z', 'c.name ASC, c.id ASC'), 'rate_high' => array('Highest hourly rate', 'c.hourly_rate DESC, c.id DESC')),
    'export' => array('ID' => 'id', 'City' => 'name', 'Vehicle' => 'car_model', 'Trip type' => 'trip_type', 'Hourly rate' => 'hourly_rate', 'Overtime rate' => 'overtime_rate', 'Night rate' => 'night_rate', 'Night start' => 'night_start', 'Night end' => 'night_end', 'Per KM rate' => 'per_km_rate', 'Status' => 'status_label'),
);

$config['notifications'] = array(
    'title' => 'Notifications',
    'select' => "n.id, n.title, n.message, n.send_to, n.driver_id, n.user_id, n.booking_id, n.added_notify_date,
        IF(n.driver_id IS NULL OR n.driver_id IN ('', '0'), 0, 1 + LENGTH(n.driver_id) - LENGTH(REPLACE(n.driver_id, ',', ''))) AS drivers,
        IF(n.user_id IS NULL OR n.user_id IN ('', '0'), 0, 1 + LENGTH(n.user_id) - LENGTH(REPLACE(n.user_id, ',', ''))) AS passengers",
    'from' => 'notification_message n',
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Title, message or booking ID', 'columns' => array('n.title', 'n.message', 'n.booking_id')),
        'send_to' => array('type' => 'select', 'label' => 'Sent by', 'options' => array('admin' => array('Admin (all)', 'n.send_to IS NOT NULL'), 'all' => array('Admin: all users', "n.send_to = 'all'"), 'passengers' => array('Admin: passengers', "n.send_to = 'passengers'"), 'drivers' => array('Admin: drivers', "n.send_to = 'drivers'"), 'specific' => array('Admin: specific users', "n.send_to = 'specific'"), 'system' => array('Automatic (rides, wallet)', 'n.send_to IS NULL'))),
        'to_whom' => array('type' => 'select', 'label' => 'Recipient', 'options' => array('driver' => array('Drivers', "n.driver_id IS NOT NULL AND n.driver_id NOT IN ('', '0')"), 'customer' => array('Passengers', "n.user_id IS NOT NULL AND n.user_id NOT IN ('', '0')"))),
        'from' => array('type' => 'from', 'label' => 'From', 'column' => 'n.added_notify_date'),
        'to' => array('type' => 'to', 'label' => 'To', 'column' => 'n.added_notify_date'),
    ),
    'sort' => array('newest' => array('Newest first', 'n.id DESC'), 'oldest' => array('Oldest first', 'n.id ASC')),
    'export' => array('ID' => 'id', 'Title' => 'title', 'Message' => 'message', 'Sent to' => 'send_to', 'Drivers' => 'drivers', 'Passengers' => 'passengers', 'Booking ID' => 'booking_id', 'Date' => 'added_notify_date'),
);

$config['sos'] = array(
    'title' => 'SOS alerts',
    'select' => "s.*, IF(s.user_type = 'driver', d.user_name, u.username) AS user_name, IF(s.user_type = 'driver', d.phone, u.mobile) AS user_phone, b.pickup_address, b.drop_address",
    'from' => "sos_alerts s LEFT JOIN userdetails u ON s.user_type = 'passenger' AND u.id = s.user_id LEFT JOIN driver_details d ON s.user_type = 'driver' AND d.id = s.user_id LEFT JOIN bookingdetails b ON b.id = s.trip_id",
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Name, phone or booking ID', 'columns' => array('u.username', 'u.mobile', 'd.user_name', 'd.phone', 's.trip_id')),
        'user_type' => array('type' => 'select', 'label' => 'Raised by', 'options' => array('passenger' => array('Passenger', "s.user_type = 'passenger'"), 'driver' => array('Driver', "s.user_type = 'driver'"))),
        'status' => array('type' => 'select', 'label' => 'Status', 'options' => array('triggered' => array('Triggered', "s.status = 'triggered'"), 'acknowledged' => array('Acknowledged', "s.status = 'acknowledged'"), 'resolved' => array('Resolved', "s.status = 'resolved'"))),
        'from' => array('type' => 'from', 'label' => 'From', 'column' => 's.triggered_at'),
        'to' => array('type' => 'to', 'label' => 'To', 'column' => 's.triggered_at'),
    ),
    'sort' => array('newest' => array('Newest first', 's.id DESC'), 'oldest' => array('Oldest first', 's.id ASC')),
    'export' => array('ID' => 'id', 'Raised by' => 'user_type', 'Name' => 'user_name', 'Phone' => 'user_phone', 'Booking ID' => 'trip_id', 'Latitude' => 'latitude', 'Longitude' => 'longitude', 'Address' => 'location_address', 'Time' => 'triggered_at', 'Status' => 'status'),
);

$no_booking = "(cd.booking_id IS NULL OR cd.booking_id = 0)";
$replies = '(SELECT COUNT(*) FROM contact_replies cr WHERE cr.contact_id = cd.id AND (cr.booking_id IS NULL OR cr.booking_id = 0))';
// The last message is not from the admin team. Answers of the first version are in contact_details.reply_message.
// The dashboard counts with the same condition: Admin::open_support_counts()
$unanswered = "COALESCE((SELECT cr.user_type FROM contact_replies cr WHERE cr.contact_id = cd.id AND (cr.booking_id IS NULL OR cr.booking_id = 0) ORDER BY cr.created_at DESC, cr.id DESC LIMIT 1),
    IF(TRIM(COALESCE(cd.reply_message, '')) <> '', 'admin', 'none')) <> 'admin'";
$config['support'] = array(
    'title' => 'Support messages',
    'select' => "cd.*, $replies AS reply_count, IF($replies > 0, 'Replied', 'New') AS reply_state, $unanswered AS unanswered,
        (SELECT cr.reply_message FROM contact_replies cr WHERE cr.contact_id = cd.id AND (cr.booking_id IS NULL OR cr.booking_id = 0) ORDER BY cr.created_at DESC, cr.id DESC LIMIT 1) AS latest_reply,
        (SELECT MAX(cr.created_at) FROM contact_replies cr WHERE cr.contact_id = cd.id AND (cr.booking_id IS NULL OR cr.booking_id = 0)) AS latest_reply_date",
    'from' => 'contact_details cd',
    'where' => $no_booking,
    'filters' => array(
        'q' => array('type' => 'search', 'label' => 'Name, email, subject or message', 'columns' => array('cd.name', 'cd.email', 'cd.subject', 'cd.description')),
        'answer' => array('type' => 'select', 'label' => 'Answer', 'options' => array('open' => array('Unanswered', $unanswered), 'done' => array('Answered', "NOT ($unanswered)"))),
    ),
    'sort' => array('newest' => array('Newest first', 'cd.created_at DESC, cd.id DESC')),
    'export' => array('ID' => 'id', 'Sent by' => 'user_type', 'Name' => 'name', 'Email' => 'email', 'Subject' => 'subject', 'Message' => 'description', 'Replies' => 'reply_count', 'State' => 'reply_state', 'Date' => 'created_at'),
);
