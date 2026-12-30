<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Tells the customer and the driver of an accepted ride that it starts soon: 60, 45, 30 and 15 minutes
 * before the pickup, and at the pickup time. Run it every 5 minutes: php index.php ride_reminders run
 * Before, this happened only while somebody had the admin dashboard open.
 */
class Ride_reminders extends CI_Controller
{
    const EVERY = 5; // minutes between two runs

    public function __construct()
    {
        parent::__construct();
        if (!is_cli()) {
            show_404();
        }
    }

    public function index()
    {
        echo "Usage: php index.php ride_reminders run\n";
    }

    public function run()
    {
        $this->load->helper('common');
        $rides = $this->db->query(
            "SELECT b.id, b.pickup_date, b.pickup_time, u.username AS customer, u.device_id AS customer_device, d.user_name AS driver, d.device_id AS driver_device
            FROM bookingdetails b
            LEFT JOIN userdetails u ON u.id = b.user_id
            LEFT JOIN driver_details d ON d.id = b.assigned_for
            WHERE b.accept_reject = 1 AND b.status NOT IN ('Cancelled', 'complete') AND b.pickup_date IN (?, ?)",
            [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))]
        )->result_array();

        $sent = 0;
        foreach ($rides as $ride) {
            $pickup = strtotime($ride['pickup_date'] . ' ' . $ride['pickup_time']);
            if (!$pickup || !$this->is_due((int) ceil(($pickup - time()) / 60))) {
                continue;
            }
            foreach (['customer', 'driver'] as $who) {
                if (empty($ride[$who . '_device'])) {
                    continue;
                }
                $time = date('H:i', $pickup);
                send_notification([
                    'title' => "Ride Start $time",
                    'body' => 'Hello ' . $ride[$who] . " Ride Start $time",
                    'sound' => 'test.mp3',
                    'android' => ['channelId' => 'high_importance_channel'],
                ], [[$ride[$who . '_device']]], ['Booking_id' => $ride['id']]);
                $sent++;
            }
        }
        echo "reminders: $sent\n";
    }

    private function is_due($minutes)
    {
        foreach ([60, 45, 30, 15, 0] as $before) {
            if ($minutes <= $before && $minutes > $before - self::EVERY) {
                return true;
            }
        }
        return false;
    }
}
