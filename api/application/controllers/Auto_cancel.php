<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Cancels ride requests that no driver accepted within 10 minutes after the pickup time.
// Also repeats waiting refunds and sends back online payments that never became a booking or wallet credit.
// Command line only, for example every 5 minutes:  php api/index.php auto_cancel run
class Auto_cancel extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!is_cli()) {
            show_404();
        }
    }

    public function index()
    {
        echo "Usage: php index.php auto_cancel run\n";
    }

    public function run()
    {
        // A second run started while this one is working does nothing
        $lock = $this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), '.auto_cancel'), 0) AS free")->row_array();
        if ($lock['free'] != 1) {
            echo "Another run is still working\n";
            return;
        }

        $this->load->model('ride_rules_model');
        $this->load->library('razorpay_service');
        $report = $this->ride_rules_model->cancel_expired_requests();
        foreach ($report['cancelled'] as $booking) {
            $this->razorpay_service->refund_booking($booking);
            $this->tell_customer($booking['user_id']);
        }
        $this->razorpay_service->retry_refunds();

        $report['cancelled'] = array_column($report['cancelled'], 'id');
        $report['unused payments refunded'] = $this->razorpay_service->refund_unused();
        foreach ($report as $result => $ids) {
            $line = $result . ': ' . count($ids) . ($ids ? ' (' . implode(',', $ids) . ')' : '');
            echo $line . "\n";
            if ($ids && $result !== 'waiting') {
                error_log('[AUTO_CANCEL] ' . $line);
            }
        }
    }

    private function tell_customer($user_id)
    {
        $user = $this->db->select('username, device_id')->where('id', $user_id)->get('userdetails')->row_array();
        if (empty($user['device_id'])) {
            return;
        }
        $name = !empty($user['username']) ? $user['username'] : 'User';
        send_notification([
            'title' => 'Ride Cancel',
            'body' => "Hello $name, your ride has been cancelled as no driver accepted it.",
            'android' => ['channelId' => 'high_importance_channel'],
        ], [[$user['device_id']]]);
    }
}
