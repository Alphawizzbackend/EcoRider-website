<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Failures go to the PHP error log: log_message() writes nothing while log_threshold is 0
class Sos_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->config->load('sos', FALSE, TRUE);
        $this->load->helper('sms');
    }

    /**
     * Record an SOS and alert the person's emergency contacts and the admin.
     * 'sent' in the result is true only when a provider accepted at least one alert.
     */
    public function trigger_sos($user_id, $user_type = 'passenger', $trip_id = null, $location_data = null)
    {
        $user = $this->get_user_data($user_id, $user_type);
        if (!$user) {
            throw new Exception('User not found');
        }

        // The app may stop waiting; the alerts must still go out
        ignore_user_abort(true);

        $location = $this->clean_location($location_data);
        $tracked = $this->db->table_exists('sos_alert_deliveries');
        if (!$tracked) {
            error_log('SOS: sos_alert_deliveries is missing, so there is no duplicate protection or retry. Run the SOS migration.');
        }

        // Two taps at the same moment must not create two alerts
        $lock = 'ecorider_sos_' . $user_type . '_' . (int) $user['id'];
        $this->db->query('SELECT GET_LOCK(?, 5)', [$lock]);

        $alert = $tracked ? $this->find_recent_alert($user['id'], $user_type, $location) : null;
        $duplicate = (bool) $alert;
        $deliveries = [];
        if (!$alert) {
            $alert = $this->create_alert($user, $user_type, $trip_id, $location);
            if ($alert) {
                $deliveries = $this->create_deliveries($alert['id'], $user, $tracked);
                $this->notify_admin_panel($alert['id'], $user, $user_type);
            }
        }

        $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);

        if (!$alert) {
            throw new Exception('The alert could not be saved');
        }

        // A repeat tap sends again only to those who have not been reached
        if ($duplicate) {
            $deliveries = $this->get_deliveries($alert['id']);
        }
        $deliveries = $this->deliver($alert, $user, $deliveries, $tracked, 2, time() + (int) $this->config->item('sos_request_budget'));

        return $this->summarise($alert, $deliveries, $duplicate, $user_type);
    }

    /**
     * Send again what failed earlier. Called by the Sos_retry command.
     */
    public function retry_failed_deliveries()
    {
        $counts = ['alerts' => 0, 'sent' => 0, 'not_sent' => 0];
        if (!$this->db->table_exists('sos_alert_deliveries')) {
            return $counts;
        }

        $since = date('Y-m-d H:i:s', time() - 60 * (int) $this->config->item('sos_retry_minutes'));
        $alerts = $this->db->where('status', 'triggered')->where('triggered_at >=', $since)
            ->order_by('id')->get('sos_alerts')->result_array();

        foreach ($alerts as $alert) {
            $before = $this->get_deliveries($alert['id']);
            $open = array_filter($before, function ($d) {
                return $d['status'] !== 'sent';
            });
            $user = $open ? $this->get_user_data($alert['user_id'], $alert['user_type']) : null;
            if (!$user) {
                continue;
            }
            $counts['alerts']++;
            $after = $this->deliver($alert, $user, $before, true, 1, time() + 60);
            foreach ($after as $i => $delivery) {
                if ($before[$i]['status'] !== 'sent') {
                    $counts[$delivery['status'] === 'sent' ? 'sent' : 'not_sent']++;
                }
            }
        }
        return $counts;
    }

    public function get_emergency_numbers()
    {
        $this->db->select('*');
        $this->db->from('sos_emergency_numbers');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        return $this->db->get()->row_array();
    }

    /* ---------------------------------------------------------------- who and where */

    private function get_user_data($user_id, $user_type)
    {
        if (!is_scalar($user_id) || !ctype_digit((string) $user_id)) {
            return null;
        }
        $contacts = 'emergency_contact1, emergency_contact2, emergency_contact1_email, emergency_contact2_email';
        if ($user_type === 'driver') {
            $this->db->select('id, user_name as name, phone, ' . $contacts)->from('driver_details');
        } else {
            $this->db->select('id, username as name, mobile as phone, ' . $contacts)->from('userdetails');
        }
        return $this->db->where('id', (int) $user_id)->get()->row_array();
    }

    /** The coordinates that were sent, or null when they are missing or unusable. Never a guess. */
    private function clean_location($data)
    {
        $lat = isset($data['lat']) ? $data['lat'] : null;
        $lng = isset($data['lng']) ? $data['lng'] : null;
        $usable = is_numeric($lat) && is_numeric($lng)
            && abs((float) $lat) <= 90 && abs((float) $lng) <= 180
            && !((float) $lat == 0 && (float) $lng == 0);

        // The admin page prints the address as HTML
        $address = isset($data['address']) && is_string($data['address']) ? $data['address'] : '';
        $address = trim(preg_replace('/[<>"`\x00-\x1F]+/', ' ', $address));

        return [
            'available' => $usable,
            'lat' => $usable ? round((float) $lat, 8) : null,
            'lng' => $usable ? round((float) $lng, 8) : null,
            'address' => function_exists('mb_substr') ? mb_substr($address, 0, 300, 'UTF-8') : substr($address, 0, 300),
        ];
    }

    /** The person's own booking: the one named, or the ride now under way. */
    private function find_trip_id($trip_id, $user_id, $user_type)
    {
        $this->db->select('uneaque_id')->from('bookingdetails')
            ->where($user_type === 'driver' ? 'assigned_for' : 'user_id', (string) $user_id);
        if ($trip_id !== null && $trip_id !== '' && is_scalar($trip_id)) {
            $this->db->where('uneaque_id', (string) $trip_id);
        } else {
            // Old rides that were never closed still have the running state
            $this->db->where('status', 'Processing')->where('accept_reject', 6)
                ->where('date_added >=', date('Y-m-d H:i:s', strtotime('-3 days')));
        }
        $row = $this->db->order_by('id', 'DESC')->limit(1)->get()->row_array();
        return $row && ctype_digit((string) $row['uneaque_id']) ? (int) $row['uneaque_id'] : null;
    }

    /* ---------------------------------------------------------------- the alert record */

    private function find_recent_alert($user_id, $user_type, $location)
    {
        $since = date('Y-m-d H:i:s', time() - (int) $this->config->item('sos_duplicate_seconds'));
        $alert = $this->db->where('user_id', $user_id)->where('user_type', $user_type)
            ->where('status', 'triggered')->where('triggered_at >=', $since)
            ->order_by('id', 'DESC')->limit(1)->get('sos_alerts')->row_array();

        // The first tap had no position and this one has: that is news, so alert again
        if ($alert && $location['available'] && !$this->alert_has_location($alert)) {
            return null;
        }
        return $alert;
    }

    private function create_alert($user, $user_type, $trip_id, $location)
    {
        $no_position = $this->location_columns_allow_null() ? null : 0;
        $alert = [
            'user_id' => $user['id'],
            'user_type' => $user_type,
            'trip_id' => $this->find_trip_id($trip_id, $user['id'], $user_type),
            'latitude' => $location['available'] ? $location['lat'] : $no_position,
            'longitude' => $location['available'] ? $location['lng'] : $no_position,
            'location_address' => $location['address'] !== '' ? $location['address']
                : ($location['available'] ? '' : 'Location unavailable'),
            'alert_data' => json_encode(['location_available' => $location['available']]),
            'triggered_at' => date('Y-m-d H:i:s'),
            'status' => 'triggered',
        ];
        if (!$this->db->insert('sos_alerts', $alert)) {
            error_log('SOS: the alert could not be saved for ' . $user_type . ' ' . $user['id']);
            return null;
        }
        $alert['id'] = $this->db->insert_id();
        return $alert;
    }

    private function location_columns_allow_null()
    {
        $row = $this->db->query("SHOW COLUMNS FROM sos_alerts LIKE 'latitude'")->row_array();
        return $row && $row['Null'] === 'YES';
    }

    private function alert_has_location($alert)
    {
        return $alert['latitude'] !== null && $alert['longitude'] !== null
            && !((float) $alert['latitude'] == 0 && (float) $alert['longitude'] == 0);
    }

    /** A row for the admin panel. It is a record, not proof that someone was alerted. */
    private function notify_admin_panel($alert_id, $user, $user_type)
    {
        if (!$this->db->table_exists('admin_notifications')) {
            return;
        }
        $saved = $this->db->insert('admin_notifications', [
            'type' => 'sos',
            'subtype' => $user_type,
            'reference_id' => $alert_id,
            'title' => 'New ' . $user_type . ' SOS alert',
            'message' => ucfirst($user_type) . ' ' . $user['name'] . ' has triggered an SOS alert.',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$saved) {
            error_log('SOS: admin notification not saved for alert ' . $alert_id);
        }
    }

    /* ---------------------------------------------------------------- deliveries */

    /** One entry for each address to alert. */
    private function create_deliveries($alert_id, $user, $tracked)
    {
        $targets = [
            ['contact1', 'sms', $user['emergency_contact1']],
            ['contact2', 'sms', $user['emergency_contact2']],
            ['admin', 'sms', $this->config->item('sos_admin_phone')],
            ['contact1', 'email', $user['emergency_contact1_email']],
            ['contact2', 'email', $user['emergency_contact2_email']],
            ['admin', 'email', $this->config->item('sos_admin_email')],
        ];

        $rows = [];
        $seen = [];
        foreach ($targets as $target) {
            list($type, $channel, $recipient) = $target;
            $recipient = trim((string) $recipient);
            if ($channel === 'sms') {
                $recipient = preg_replace('/[\s().-]+/', '', $recipient);
            }
            if ($recipient === '' || isset($seen[$channel . strtolower($recipient)])) {
                continue;
            }
            $seen[$channel . strtolower($recipient)] = true;

            $valid = $channel === 'sms'
                ? preg_match('/^\+?[1-9]\d{9,14}$/', $recipient)
                : filter_var($recipient, FILTER_VALIDATE_EMAIL);
            $now = date('Y-m-d H:i:s');
            $row = [
                'alert_id' => $alert_id,
                'recipient_type' => $type,
                'channel' => $channel,
                'recipient' => substr($recipient, 0, 190),
                'status' => $valid ? 'pending' : 'skipped',
                'attempts' => 0,
                'error' => $valid ? null : 'invalid_recipient',
                'provider_ref' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($tracked) {
                $this->db->insert('sos_alert_deliveries', $row);
                $row['id'] = $this->db->insert_id();
            }
            $row['is_new'] = true;
            $rows[] = $row;
        }
        return $rows;
    }

    private function get_deliveries($alert_id)
    {
        return $this->db->where('alert_id', $alert_id)->order_by('id')->get('sos_alert_deliveries')->result_array();
    }

    /** Try every delivery that is still open, at most $rounds times each and until $deadline. */
    private function deliver($alert, $user, $deliveries, $tracked, $rounds, $deadline)
    {
        $message = $this->compile_alert_message($alert, $user);

        for ($round = 1; $round <= $rounds; $round++) {
            foreach ($deliveries as $i => $delivery) {
                if (time() >= $deadline) {
                    break 2;
                }
                if (!$this->may_send($delivery) || ($tracked && !$this->claim($delivery))) {
                    continue;
                }

                $result = $this->send_one($delivery, $alert, $message);
                $delivery['status'] = $result['status'];
                $delivery['error'] = $result['error'];
                $delivery['provider_ref'] = $result['ref'];
                $delivery['attempts'] += $result['status'] === 'skipped' ? 0 : 1;
                $delivery['updated_at'] = date('Y-m-d H:i:s');
                $delivery['is_new'] = false;
                $delivery['tried'] = $result['status'] === 'skipped';
                $deliveries[$i] = $delivery;

                if ($tracked) {
                    $this->db->where('id', $delivery['id'])->update('sos_alert_deliveries', [
                        'status' => $delivery['status'],
                        'error' => $delivery['error'],
                        'provider_ref' => $delivery['provider_ref'],
                        'attempts' => $delivery['attempts'],
                        'updated_at' => $delivery['updated_at'],
                    ]);
                }
                if ($result['status'] !== 'sent') {
                    error_log('SOS alert ' . $alert['id'] . ': ' . $delivery['channel'] . ' to '
                        . $delivery['recipient_type'] . ' ' . $result['status'] . ' (' . $result['error'] . ')');
                }
            }
        }
        return $deliveries;
    }

    private function may_send($delivery)
    {
        if ($delivery['status'] === 'sent' || $delivery['error'] === 'invalid_recipient' || !empty($delivery['tried'])) {
            return false;
        }
        if ($delivery['attempts'] >= (int) $this->config->item('sos_max_attempts')) {
            return false;
        }
        // Another request is sending this one now, unless it died over a minute ago
        if ($delivery['status'] === 'pending' && empty($delivery['is_new'])) {
            return strtotime($delivery['updated_at']) < time() - 60;
        }
        return true;
    }

    /** Only one process may send a delivery at a time. */
    private function claim($delivery)
    {
        if (!empty($delivery['is_new'])) {
            // Refresh the time so that a slow first pass is not mistaken for a dead one
            $this->db->where('id', $delivery['id'])->update('sos_alert_deliveries', ['updated_at' => date('Y-m-d H:i:s')]);
            return true;
        }
        $this->db->query(
            "UPDATE sos_alert_deliveries SET status = 'pending', claims = claims + 1, updated_at = ?
             WHERE id = ? AND status = ? AND updated_at = ? AND attempts = ?",
            [date('Y-m-d H:i:s'), $delivery['id'], $delivery['status'], $delivery['updated_at'], $delivery['attempts']]
        );
        return $this->db->affected_rows() === 1;
    }

    private function send_one($delivery, $alert, $message)
    {
        if (!$this->config->item('sos_alerts_enabled')) {
            return ['status' => 'skipped', 'ref' => null, 'error' => 'alerts_disabled'];
        }
        return $delivery['channel'] === 'sms'
            ? send_sms($delivery['recipient'], $message)
            : $this->send_email($delivery['recipient'], 'URGENT: ' . $alert['user_type'] . ' SOS alert', $message);
    }

    private function send_email($to, $subject, $message)
    {
        $host = $this->config->item('sos_smtp_host');
        $from = $this->config->item('sos_email_from');
        if ($host === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'skipped', 'ref' => null, 'error' => 'email_not_configured'];
        }

        if (!isset($this->sos_email)) {
            // Own settings, so that config/email.php is not used
            $this->load->library('email', [
                'protocol' => 'smtp',
                'smtp_host' => $host,
                'smtp_port' => $this->config->item('sos_smtp_port'),
                'smtp_user' => $this->config->item('sos_smtp_user'),
                'smtp_pass' => $this->config->item('sos_smtp_pass'),
                'smtp_crypto' => $this->config->item('sos_smtp_crypto'),
                'smtp_timeout' => (int) $this->config->item('sos_send_timeout'),
                'charset' => 'utf-8',
                'newline' => "\r\n",
                'crlf' => "\r\n",
            ], 'sos_email');
        }
        $email = get_instance()->sos_email;
        $email->clear();
        $email->from($from, 'EcoRider SOS');
        $email->to($to);
        $email->subject($subject);
        $email->message($message);

        // The library raises a PHP warning when the server cannot be reached
        return @$email->send()
            ? ['status' => 'sent', 'ref' => null, 'error' => null]
            : ['status' => 'failed', 'ref' => null, 'error' => 'email_send_failed'];
    }

    private function compile_alert_message($alert, $user)
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $user['name']));
        $lines = ['EcoRider SOS: ' . $alert['user_type'] . ' ' . $name . ' (' . $user['phone'] . ') needs help.'];

        if ($this->alert_has_location($alert)) {
            if ($alert['location_address'] !== '') {
                $lines[] = 'Near: ' . $alert['location_address'];
            }
            $lines[] = 'Map: https://maps.google.com/?q=' . (float) $alert['latitude'] . ',' . (float) $alert['longitude'];
        } else {
            $lines[] = 'Location unavailable. Please call them.';
        }
        if (!empty($alert['trip_id'])) {
            $lines[] = 'Booking: ' . $alert['trip_id'];
        }
        $lines[] = 'Time: ' . $alert['triggered_at'];
        return implode("\n", $lines);
    }

    /* ---------------------------------------------------------------- the honest answer */

    private function summarise($alert, $deliveries, $duplicate, $user_type)
    {
        $contacts = [];
        $admin = false;
        $pending = false;
        foreach ($deliveries as $delivery) {
            $sent = $delivery['status'] === 'sent';
            $pending = $pending || $delivery['status'] === 'pending';
            if ($delivery['recipient_type'] === 'admin') {
                $admin = $admin || $sent;
            } else {
                $type = $delivery['recipient_type'];
                $contacts[$type] = !empty($contacts[$type]) || $sent;
            }
        }
        $total = count($contacts);
        $reached = count(array_filter($contacts));
        $call = ' Call your local emergency number now.';

        if ($reached > 0) {
            $message = 'SOS alert sent to ' . $reached . ' of ' . $total . ' emergency contacts.';
        } elseif ($admin) {
            $message = ($total ? 'Your emergency contacts could not be reached.' : 'You have no emergency contacts saved.')
                . ' The EcoRider team has been alerted.' . $call;
        } elseif ($pending) {
            $message = 'Your SOS is still being sent and is not confirmed yet.' . $call;
        } else {
            $message = 'SOS alert could NOT be sent.' . $call;
        }
        if (!$this->alert_has_location($alert)) {
            $message .= ' Your location was not available.';
        }

        return [
            'log_id' => (int) $alert['id'],
            'user_type' => $user_type,
            'sent' => $reached > 0 || $admin,
            'message' => $message,
            'duplicate' => $duplicate,
            'location_available' => $this->alert_has_location($alert),
            'contacts_total' => $total,
            'contacts_reached' => $reached,
            'admin_alerted' => $admin,
        ];
    }
}
