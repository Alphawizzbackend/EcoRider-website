<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * The one rule for the state of a booking in the admin panel, as an SQL expression.
 *
 * completed  the ride was finished (status "complete" and accept_reject 3)
 * disputed   the two columns contradict each other (for example status "complete" with the cancel code 4).
 *            These are never counted as earned and never as cancelled until the owner decides about them.
 * cancelled  cancelled by the customer, the driver or automatically
 * ongoing    accepted (1, 2) or started (6)
 * pending    waiting for a driver
 */
function booking_state_sql($alias = 'b')
{
    return "CASE WHEN $alias.status = 'complete' AND $alias.accept_reject = 3 THEN 'completed'
        WHEN $alias.status = 'complete' OR $alias.accept_reject = 3 THEN 'disputed'
        WHEN $alias.status = 'Cancelled' OR $alias.accept_reject IN (4, 5) THEN 'cancelled'
        WHEN $alias.accept_reject IN (1, 2, 6) THEN 'ongoing'
        ELSE 'pending' END";
}

/**
 * The text shown for a booking row that has "state", "status" and "accept_reject".
 */
function booking_state_label($row)
{
    switch ($row['state']) {
        case 'completed':
            return 'Completed';
        case 'disputed':
            return 'Needs review (status conflict)';
        case 'ongoing':
            return $row['accept_reject'] == 6 ? 'Ongoing (started)' : 'Ongoing (accepted)';
        case 'cancelled':
            return $row['accept_reject'] == 5 ? 'Cancelled by driver' : ($row['accept_reject'] == 4 ? 'Cancelled by customer / expired' : 'Cancelled');
        default:
            return 'Pending';
    }
}

/**
 * Number of bookings and commission per state: array(state => array(bookings, commission, gst, fare)).
 */
function booking_state_totals($db, $from = '', $to = '', $city = '')
{
    $where = array();
    $binds = array();
    if ($from !== '') {
        $where[] = 'b.created_date >= ?';
        $binds[] = $from;
    }
    if ($to !== '') {
        $where[] = 'b.created_date <= ?';
        $binds[] = $to;
    }
    if ($city !== '') {
        $where[] = 'LOWER(TRIM(b.city_name)) = ?';
        $binds[] = $city;
    }
    $totals = array_fill_keys(array('pending', 'ongoing', 'completed', 'cancelled', 'disputed'), array('bookings' => 0, 'commission' => 0.0, 'gst' => 0.0, 'fare' => 0.0));
    $rows = $db->query('SELECT ' . booking_state_sql('b') . ' AS state, COUNT(*) AS bookings, COALESCE(SUM(b.admin_commision), 0) AS commission,
        COALESCE(SUM(b.gst_amount), 0) AS gst, COALESCE(SUM(b.amount), 0) AS fare FROM bookingdetails b'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY state', $binds)->result_array();
    foreach ($rows as $row) {
        $totals[$row['state']] = array('bookings' => (int) $row['bookings'], 'commission' => (float) $row['commission'], 'gst' => (float) $row['gst'], 'fare' => (float) $row['fare']);
    }

    return $totals;
}
