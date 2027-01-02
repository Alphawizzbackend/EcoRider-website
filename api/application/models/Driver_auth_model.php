<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'models/Ride_rules_model.php';

/**
 * Driver login, sessions, one-time codes and passwords. Settings: config/driver_auth.php.
 * All times are compared with the database clock.
 */
class Driver_auth_model extends CI_Model
{
    // Checked when there is no usable password, so that every wrong login takes the same time
    const DUMMY_HASH = '$2y$10$As8nHXKCXl9lEwqkiE9VkeLt4Zc6JpOT2/5wEuGBQtCKL3QnSHSQe';

    const UNAVAILABLE = 'This service is not available right now. Please try again later.';

    // Customer_auth_model uses the same code with its own tables
    protected $accounts = 'driver_details';
    protected $sessions = 'driver_sessions';
    protected $otps = 'driver_auth_otps';
    protected $attempts = 'driver_auth_attempts';
    protected $owner = 'driver_id';
    protected $phone_column = 'phone';
    protected $otp_text = 'driver_otp_text';
    protected $single_device = true; // a new login ends the others
    protected $email_subject = 'Your EcoRider Driver OTP';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->config->load('driver_auth', FALSE, TRUE);
        $this->config->load('test_otp', FALSE, TRUE); // only on a development server
    }

    // ---------------------------------------------------------------- accounts

    /** The last 10 digits, or '' when it is not a mobile number. */
    public function normalize_phone($phone)
    {
        $digits = is_string($phone) ? preg_replace('/[\s()+-]/', '', $phone) : '';
        return preg_match('/^(?:0|91)?([0-9]{10})$/D', $digits, $m) ? $m[1] : '';
    }

    public function normalize_email($email)
    {
        $email = is_string($email) ? strtolower(trim($email)) : '';
        return strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    /** ['phone' | 'email', the cleaned value], or null when it is neither. */
    public function identifier($value)
    {
        $value = is_string($value) ? trim($value) : '';
        $phone = $this->normalize_phone($value);
        $email = $phone === '' ? $this->normalize_email($value) : '';
        if ($phone === '' && $email === '') {
            return null;
        }
        return $phone !== '' ? ['phone', $phone] : ['email', $email];
    }

    public function find_by_phone($phone)
    {
        return $phone === '' ? null : $this->pick($this->rows("RIGHT(REPLACE(d.{$this->phone_column}, ' ', ''), 10) = ?", $phone));
    }

    public function find_by_email($email)
    {
        return $email === '' ? null : $this->pick($this->rows('LOWER(TRIM(d.email)) = ?', $email));
    }

    public function find($driver_id)
    {
        $rows = $this->rows('d.id = ?', (int) $driver_id);
        return $rows ? $rows[0] : null;
    }

    protected function rows($where, $value)
    {
        return $this->db->query(
            'SELECT d.*, ' . Ride_rules_model::REJECTED_SQL . " AS rejected FROM driver_details d WHERE $where ORDER BY d.id",
            [$value]
        )->result();
    }

    /**
     * Some old accounts share a number or an email. An active account goes first, then the oldest.
     * When the accounts belong to different numbers nobody can tell which one is meant: no account.
     */
    private function pick($rows)
    {
        $active = array_filter($rows, function ($row) {
            return $row->is_active == 1 && $row->is_block != 1;
        });
        $rows = array_values($active ?: $rows);
        $phones = array_unique(array_map(function ($row) {
            return substr(preg_replace('/\D/', '', (string) $row->phone), -10);
        }, $rows));
        return count($phones) === 1 ? $rows[0] : null;
    }

    /** active, rejected (may only correct the profile), inactive or blocked */
    public function state($driver)
    {
        if ($driver->is_block == 1) {
            return 'blocked';
        }
        if ($driver->is_active != 1) {
            return 'inactive';
        }
        return $driver->rejected ? 'rejected' : 'active';
    }

    /** Why this account cannot log in, or null. The app looks for the word "Approve". */
    public function login_refusal($driver)
    {
        switch ($this->state($driver)) {
            case 'blocked':
                return 'Your account is blocked. Please contact support.';
            case 'inactive':
                return 'User Not Approve ! Contact For Admin';
        }
        return null;
    }

    /** An error when another driver has this email or phone, else null. '' is not checked. */
    public function contact_taken($email, $phone, $except_id = 0)
    {
        if ($phone !== '' && $this->db->query(
            "SELECT 1 FROM {$this->accounts} WHERE RIGHT(REPLACE({$this->phone_column}, ' ', ''), 10) = ? AND id <> ? LIMIT 1", [$phone, (int) $except_id]
        )->row()) {
            return 'This mobile number is already registered. Please log in.';
        }
        if ($email !== '' && $this->db->query(
            "SELECT 1 FROM {$this->accounts} WHERE LOWER(TRIM(email)) = ? AND id <> ? LIMIT 1", [$email, (int) $except_id]
        )->row()) {
            return 'The given Email Id already exists.';
        }
        return null;
    }

    /**
     * Checks a changed email or phone of a profile, because both are used to log in.
     * An unchanged value always passes, so that old accounts can still save their profile.
     */
    public function profile_contact_error($driver_id, $email, $phone)
    {
        $driver = $this->find($driver_id);
        if (!$driver) {
            return 'User Not found';
        }
        $new_email = strtolower(trim((string) $email));
        $new_phone = $this->normalize_phone((string) $phone);
        if ($new_email === strtolower(trim((string) $driver->email))) {
            $new_email = '';
        } elseif ($this->normalize_email($new_email) === '') {
            return 'Please enter a valid email address.';
        }
        if (trim((string) $phone) === trim((string) $driver->phone) || $new_phone === $this->normalize_phone((string) $driver->phone)) {
            $new_phone = '';
            if (trim((string) $phone) === '') {
                return trim((string) $driver->phone) === '' ? $this->contact_taken($new_email, '', $driver_id) : 'Please enter a valid mobile number.';
            }
        } elseif ($new_phone === '') {
            return 'Please enter a valid mobile number.';
        }
        $this->lock_signup();
        return $this->contact_taken($new_email, $new_phone, $driver_id);
    }

    /** Two signups or profile changes at the same time cannot take the same number or email. */
    public function lock_signup()
    {
        $this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), '.', ?, '_signup'), 15)", [str_replace('_id', '', $this->owner)]); // released at the end of the request
    }

    // ---------------------------------------------------------------- passwords

    public function password_error($password, $email = '', $phone = '')
    {
        if (!is_string($password) || strlen($password) < 8) {
            return 'Password must be at least 8 characters.';
        }
        // bcrypt only reads the first 72 bytes
        if (strlen($password) > 72 || strpos($password, "\0") !== false) {
            return 'Password must not be longer than 72 characters.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one letter and one number.';
        }
        $lower = strtolower($password);
        if (($email !== '' && $lower === strtolower($email)) || in_array($lower, ['password1', 'password12', 'password123', 'qwerty123', 'abcd1234', 'abc12345', '1234abcd'], true)) {
            return 'This password is too easy to guess. Please choose another one.';
        }
        return null;
    }

    public function hash_password($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /** Only real password hashes. Old md5 values are compared in password_matches(). */
    protected function usable_hash($hash)
    {
        return is_string($hash) && $hash !== '' && !empty(password_get_info($hash)['algo']);
    }

    /** Compares with the stored password. Takes the same time when there is no usable one. */
    protected function password_matches($password, $stored)
    {
        $usable = $this->usable_hash($stored);
        $matches = password_verify((string) $password, $usable ? $stored : self::DUMMY_HASH);
        // Old driver passwords: md5, cut to 30 characters by the old column. After a correct login a new hash replaces it.
        if ((string) $password !== '' && is_string($stored) && preg_match('/^[0-9a-f]{30}([0-9a-f]{2})?$/D', $stored)) {
            return hash_equals($stored, substr(md5((string) $password), 0, strlen($stored)));
        }
        return $usable && $matches;
    }

    /** The columns for a new password. */
    protected function password_columns($password)
    {
        return ['password' => $this->hash_password($password)];
    }

    /** False until the database update was applied: a shorter column would cut new hashes. */
    public function ready()
    {
        $row = $this->db->query(
            "SELECT (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'password') AS size,
                    (SELECT COUNT(*) FROM information_schema.TABLES
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?)) AS found",
            [$this->accounts, $this->sessions, $this->otps, $this->attempts]
        )->row();
        $ready = $row->size >= 255 && $row->found == 3;
        if (!$ready) {
            error_log('[DRIVER_AUTH] the database update for the login is missing: ' . $this->sessions);
        }
        return $ready;
    }

    /** ['driver' => row] or ['error' => text]. The same error for an unknown email and a wrong password. */
    public function check_password($email, $password)
    {
        $window = (int) $this->config->item('driver_login_window');
        $by_email = $this->hit('login:' . strtolower(trim((string) $email)), $this->config->item('driver_login_wrong'), $window);
        $by_ip = $this->hit('wrong_ip:' . $this->input->ip_address(), $this->config->item('driver_ip_wrong'), $window);
        if (!$by_email || !$by_ip) {
            return ['error' => 'Too many wrong attempts. Please try again after ' . ceil($window / 60) . ' minutes, or log in with an OTP.'];
        }

        $driver = $this->find_by_email($this->normalize_email($email));
        if (!$this->password_matches($password, $driver ? $driver->password : null)) {
            return ['error' => 'Incorrect email or password.'];
        }

        $this->forget('login:' . strtolower(trim((string) $email)));
        $this->db->delete($this->attempts, ['id' => $by_ip]);
        if (password_needs_rehash($driver->password, PASSWORD_DEFAULT)) {
            $this->db->where('id', $driver->id)->update($this->accounts, ['password' => $this->hash_password($password)]);
        }
        return ['driver' => $driver];
    }

    /** Stores the new password and ends every session (but not $keep) and every open code of the account. */
    public function change_password($driver_id, $password, $keep = 0)
    {
        $driver_id = (int) $driver_id;
        $this->db->trans_start();
        $this->lock_account($driver_id);
        $this->db->where('id', $driver_id)->update($this->accounts, $this->password_columns($password));
        $this->end_sessions($driver_id, 'password', $keep);
        $this->db->query('UPDATE ' . $this->otps . ' SET consumed_at = IFNULL(consumed_at, NOW()), grant_used_at = IF(grant_hash IS NULL, NULL, IFNULL(grant_used_at, NOW())) WHERE ' . $this->owner . ' = ?', [$driver_id]);
        $this->db->trans_complete();
        return $this->db->trans_status() !== FALSE;
    }

    // ---------------------------------------------------------------- one-time codes

    /** 'sms' for a phone. For an email address 'email' when that is set up, else 'sms'. Null: cannot send. */
    public function channel($to_email = false)
    {
        if (!$to_email && $this->test_mode()) {
            return 'sms'; // needs no SMS gateway, see deliver()
        }
        if ($this->outbox() !== '') {
            return $to_email ? 'email' : 'sms';
        }
        $smtp = $this->config->item('driver_otp_smtp');
        if ($to_email && $smtp['smtp_host'] !== '' && filter_var($this->config->item('driver_otp_email_from'), FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }
        $sms = $this->config->item('driver_otp_sms');
        if ($sms['url'] !== '' && $sms['success'] !== '' && !empty($sms['fields'])) {
            return 'sms';
        }
        error_log('[DRIVER_AUTH] no SMS gateway is set up, so no OTP can be sent (OTP_SMS_*)');
        return null;
    }

    /**
     * Makes a new code; earlier codes for the same purpose stop working. ['code' => ...] or ['error' => text].
     * For a password reset the driver may be null: the request then looks the same as for a real account.
     */
    public function new_code($purpose, $identifier, $driver_id = null)
    {
        $cooldown = (int) $this->config->item('driver_otp_cooldown');
        $lock = 'otp.' . md5($this->db->database . $this->otps . $purpose . $identifier);
        $this->db->query('SELECT GET_LOCK(?, 5)', [$lock]);
        $last = $this->db->query(
            'SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM ' . $this->otps . ' WHERE purpose = ? AND identifier = ? ORDER BY id DESC LIMIT 1',
            [$purpose, $identifier]
        )->row();
        if ($last && $last->age < $cooldown) {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
            return ['error' => 'Please wait ' . ($cooldown - max(0, $last->age)) . ' seconds before you request another OTP.', 'wait' => $cooldown - max(0, $last->age)];
        }
        if (!$this->hit('send:' . $identifier, $this->config->item('driver_otp_per_hour'), 3600)
            || !$this->hit('send_ip:' . $this->input->ip_address(), $this->config->item('driver_ip_codes_per_hour'), 3600)) {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
            return ['error' => 'Too many OTP requests. Please try again after one hour.'];
        }

        $length = (int) $this->config->item('driver_otp_length');
        $code = str_pad((string) random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
        $this->db->query('UPDATE ' . $this->otps . ' SET consumed_at = NOW() WHERE purpose = ? AND identifier = ? AND consumed_at IS NULL', [$purpose, $identifier]);
        $this->db->query(
            'INSERT INTO ' . $this->otps . ' (purpose, identifier, ' . $this->owner . ', code_hash, created_at, expires_at) VALUES (?, ?, ?, ?, NOW(), NOW() + INTERVAL ? MINUTE)',
            [$purpose, $identifier, $driver_id, password_hash($code, PASSWORD_DEFAULT), (int) $this->config->item('driver_otp_minutes')]
        );
        $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        if (random_int(1, 50) === 1) {
            $this->db->query('DELETE FROM ' . $this->otps . ' WHERE created_at < NOW() - INTERVAL 7 DAY');
        }
        return ['code' => $code];
    }

    /** Checks a code and uses it up. ['row' => ...] or ['error' => text]. */
    public function use_code($purpose, $identifier, $code)
    {
        $window = (int) $this->config->item('driver_login_window');
        $by_ip = $this->hit('wrong_ip:' . $this->input->ip_address(), $this->config->item('driver_ip_wrong'), $window);
        if (!$this->hit("code:$purpose:$identifier", $this->config->item('driver_otp_wrong_per_hour'), 3600) || !$by_ip) {
            return ['error' => 'Too many wrong attempts. Please try again later.'];
        }

        $row = $this->db->query(
            'SELECT * FROM ' . $this->otps . ' WHERE purpose = ? AND identifier = ? AND consumed_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1',
            [$purpose, $identifier]
        )->row();
        // The attempt is counted before the check, so many requests at once do not get more tries
        if ($row) {
            $this->db->query('UPDATE ' . $this->otps . ' SET attempts = attempts + 1 WHERE id = ? AND attempts < ? AND consumed_at IS NULL', [$row->id, (int) $this->config->item('driver_otp_attempts')]);
            if ($this->db->affected_rows() !== 1) {
                $row = null;
            }
        }
        $matches = password_verify((string) $code, $row ? $row->code_hash : self::DUMMY_HASH);
        if (!$row || !$matches || ($purpose !== 'signup' && !$row->{$this->owner})) {
            return ['error' => 'Wrong or expired OTP. Please check it, or request a new one.'];
        }
        $this->db->query('UPDATE ' . $this->otps . ' SET consumed_at = NOW() WHERE id = ? AND consumed_at IS NULL', [$row->id]);
        if ($this->db->affected_rows() !== 1) {
            return ['error' => 'Wrong or expired OTP. Please check it, or request a new one.'];
        }
        $this->forget("code:$purpose:$identifier");
        $this->db->delete($this->attempts, ['id' => $by_ip]);
        return ['row' => $row];
    }

    /** A one-time token which proves that the code of this row was entered. */
    public function new_grant($otp_id, $minutes)
    {
        $token = bin2hex(random_bytes(32));
        $this->db->query('UPDATE ' . $this->otps . ' SET grant_hash = ?, grant_expires_at = NOW() + INTERVAL ? MINUTE WHERE id = ?', [hash('sha256', $token), (int) $minutes, (int) $otp_id]);
        return $token;
    }

    public function find_grant($purpose, $token)
    {
        if (!is_string($token) || $token === '') {
            return null;
        }
        return $this->db->query(
            'SELECT *, ' . $this->owner . ' AS account_id FROM ' . $this->otps . ' WHERE purpose = ? AND grant_hash = ? AND grant_used_at IS NULL AND grant_expires_at > NOW()',
            [$purpose, hash('sha256', $token)]
        )->row();
    }

    public function use_grant($id)
    {
        $this->db->query('UPDATE ' . $this->otps . ' SET grant_used_at = NOW() WHERE id = ? AND grant_used_at IS NULL', [(int) $id]);
        return $this->db->affected_rows() === 1;
    }

    /** Sends the code. The code itself is never logged. */
    public function deliver($channel, $driver_or_phone, $code)
    {
        $phone = is_object($driver_or_phone) ? $this->normalize_phone((string) $driver_or_phone->phone) : $driver_or_phone;
        $to = $channel === 'email' ? $this->normalize_email((string) $driver_or_phone->email) : $phone;
        $text = strtr($this->config->item($this->otp_text), ['{otp}' => $code, '{minutes}' => $this->config->item('driver_otp_minutes')]);
        if ($channel === 'sms' && $this->test_mode()) {
            return true; // the test app shows the code, see test_otp()
        }
        if ($to === '') {
            $result = ['status' => 'failed', 'error' => 'no_address'];
        } elseif ($this->outbox() !== '') {
            $line = json_encode(['at' => date('c'), 'by' => $channel, 'to' => $to, 'otp' => $code]) . "\n";
            $result = ['status' => file_put_contents($this->outbox(), $line, FILE_APPEND | LOCK_EX) ? 'sent' : 'failed', 'error' => 'outbox'];
        } elseif ($channel === 'email') {
            $result = $this->send_email($to, $text);
        } else {
            $this->load->helper('sms');
            $result = send_sms($to, $text, $this->config->item('driver_otp_sms'));
        }
        if ($result['status'] !== 'sent') {
            error_log('[DRIVER_AUTH] OTP not sent by ' . $channel . ': ' . $result['error']);
            return false;
        }
        return true;
    }

    private function send_email($to, $text)
    {
        try {
            $this->load->library('email');
            $this->email->clear(TRUE);
            $this->email->initialize($this->config->item('driver_otp_smtp') + [
                'protocol' => 'smtp', 'smtp_timeout' => 8, 'charset' => 'utf-8', 'mailtype' => 'text', 'newline' => "\r\n", 'crlf' => "\r\n",
            ]);
            $this->email->from($this->config->item('driver_otp_email_from'), 'EcoRider');
            $this->email->to($to);
            $this->email->subject($this->email_subject);
            $this->email->message($text);
            return @$this->email->send() ? ['status' => 'sent'] : ['status' => 'failed', 'error' => 'smtp'];
        } catch (Throwable $e) {
            return ['status' => 'failed', 'error' => 'smtp ' . get_class($e)];
        }
    }

    /** The test file, only for requests from this computer. */
    protected function outbox()
    {
        $local = in_array(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', ['127.0.0.1', '::1'], true);
        return $local && ENVIRONMENT !== 'production' ? (string) $this->config->item('driver_otp_outbox') : '';
    }

    /**
     * Development server without an SMS gateway: true when this request may see the code, for any number.
     * Every condition of config/test_otp.php must be met. That file is missing on all other servers.
     */
    protected function test_mode()
    {
        $test = $this->config->item('test_otp');
        if (!is_array($test)) {
            return false;
        }
        $until = isset($test['until']) ? DateTime::createFromFormat('!Y-m-d', (string) $test['until']) : false;
        $host = strtolower((string) preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
        $key = isset($_SERVER['HTTP_X_TEST_OTP_KEY']) ? (string) $_SERVER['HTTP_X_TEST_OTP_KEY'] : '';
        $hash = isset($test['key_hash']) ? (string) $test['key_hash'] : '';
        return $until && $until >= new DateTime('today') && $until <= new DateTime('today +31 days')
            && !empty($test['host']) && $host === strtolower((string) $test['host'])
            && strlen($key) >= 32 && strlen($hash) === 64 && hash_equals($hash, hash('sha256', $key));
    }

    /** Tests without an SMS gateway: the field with the code for the app's OTP page. Else empty. */
    public function test_otp($code)
    {
        $local = $this->config->item('otp_show_in_app') === true && $this->outbox() !== '';
        return $local || $this->test_mode() ? ['test_otp' => $code] : [];
    }

    // ---------------------------------------------------------------- sessions

    /**
     * Logs the driver in on this device and out on every other one. Used by both login methods.
     * Returns the fields which the app needs; only the hash of the token is stored.
     */
    public function start_session($driver, $method, $device_id, $fcm_id)
    {
        $driver_id = (int) $driver->id;
        $device_id = is_string($device_id) ? substr($device_id, 0, 255) : '';
        $token = bin2hex(random_bytes(32));
        $days = (int) $this->config->item('driver_session_max_days');

        $this->db->trans_start();
        $this->lock_account($driver_id);
        if ($this->single_device) {
            $this->end_sessions($driver_id, 'other_device');
        }
        $this->db->query(
            'INSERT INTO ' . $this->sessions . ' (' . $this->owner . ', token_hash, login_method, device_id, created_at, last_used_at, expires_at) VALUES (?, ?, ?, ?, NOW(), NOW(), NOW() + INTERVAL ? DAY)',
            [$driver_id, hash('sha256', $token), $method, $device_id, $days]
        );
        if ($this->single_device) {
            // Older record of the device in use, read by get_profile_driver
            $this->db->insert('user_sessions', ['device_info' => $device_id, 'user_email' => $driver->phone, 'sessionToken' => '']);
        }
        if (is_string($fcm_id) && $fcm_id !== '' && $fcm_id !== 'null') {
            $this->db->where('id', $driver_id)->update($this->accounts, ['device_id' => substr($fcm_id, 0, 250), 'user_gcm_code' => substr($fcm_id, 0, 255)]);
        }
        $this->db->trans_complete();
        if ($this->db->trans_status() === FALSE) {
            return null;
        }
        return ['token' => $token, 'token_type' => 'Bearer', 'expires_in' => $days * 86400, 'account_state' => $this->state($driver)];
    }

    /** Two logins of one account at the same moment wait for each other instead of ending in a deadlock. */
    protected function lock_account($id)
    {
        $this->db->query("SELECT id FROM {$this->accounts} WHERE id = ? FOR UPDATE", [(int) $id]);
    }

    public function end_sessions($driver_id, $reason, $keep = 0)
    {
        $this->db->query('UPDATE ' . $this->sessions . ' SET revoked_at = NOW(), revoke_reason = ? WHERE ' . $this->owner . ' = ? AND id <> ? AND revoked_at IS NULL', [$reason, (int) $driver_id, (int) $keep]);
    }

    /**
     * The driver deletes the own account. Returns '' or why it is not possible. The row with its number stays without
     * personal data, because the rides, payments and wallet entries point to it.
     */
    public function close_driver_account($id)
    {
        $this->db->trans_start();
        $this->lock_account($id);
        $wallet = round((float) $this->db->select('wallet_amount')->where('id', (int) $id)->get('driver_details')->row('wallet_amount'), 2);
        $rides = $this->db->where('assigned_for', (string) (int) $id)->where_in('accept_reject', ['1', '6'])
            ->where_not_in('status', ['Cancelled', 'complete'])->count_all_results('bookingdetails');
        $withdrawals = $this->db->where(['driver_id' => (int) $id, 'status' => 0])->count_all_results('send_widraw');
        $problem = '';
        if ($rides > 0) {
            $problem = 'You have an open ride. Please complete it before you delete your account.';
        } elseif ($withdrawals > 0) {
            $problem = 'Your withdrawal request is still open. Please wait until it is paid before you delete your account.';
        } elseif ($wallet >= 1) {
            // Only whole rupees can be withdrawn, so a rest below Rs 1 is no reason to refuse
            $problem = 'You still have Rs ' . $wallet . ' in your wallet. Please withdraw Rs ' . floor($wallet) . ' before you delete your account.';
        } elseif ($wallet < 0) {
            $problem = 'You still owe Rs ' . abs($wallet) . '. Please add this amount to your wallet before you delete your account.';
        } else {
            $empty = array_fill_keys(['name', 'password', 'phone', 'address', 'region', 'state', 'city', 'pin_code', 'email', 'license_no', 'driving_expire', 'driving_exp', 'car_no', 'gender', 'dob', 'date_of_birth', 'bank_chaque', 'latitude', 'longitude', 'preffered_location', 'home_address', 'device_id', 'user_gcm_code', 'insurance_no', 'insurance', 'driving_licence_no', 'pan_card', 'aadhar_card', 'vehical_imege', 'otp', 'ifsc_code', 'upi_id', 'driving_licence_photo', 'driving_licence_photo_back', 'police_verification_document', 'referral_code', 'friends_code', 'emergency_contact1', 'emergency_contact2', 'emergency_contact1_email', 'emergency_contact2_email'], null);
            $empty += array_fill_keys(['aadhar_card_f', 'aadhar_card_b', 'bank_name', 'account_number', 'user_image'], '');
            $this->db->where('id', (int) $id)->update('driver_details', $empty + ['user_name' => 'Deleted driver', 'user_status' => 'Deleted', 'is_active' => 0, 'online_ofline' => 0]);
            $this->end_sessions($id, 'deleted');
        }
        $this->db->trans_complete();
        return $problem === '' && $this->db->trans_status() === FALSE ? 'The account could not be deleted. Please try again.' : $problem;
    }

    /** Ends the session of the token in this request. Returns its driver id, or 0. */
    public function logout()
    {
        $session = $this->session_row($this->bearer_token());
        if (!$session) {
            return 0;
        }
        $this->db->query("UPDATE {$this->sessions} SET revoked_at = NOW(), revoke_reason = 'logout' WHERE id = ? AND revoked_at IS NULL", [$session->id]);
        // Without this the next driver on this phone would get the notifications of this one
        if ($this->db->affected_rows() === 1) {
            $this->forget_device($session);
        }
        return (int) $session->{$this->owner};
    }

    protected function forget_device($session)
    {
        $this->db->where('id', $session->driver_id)->update($this->accounts, ['device_id' => '']);
    }

    protected function session_row($token)
    {
        return $token === '' ? null : $this->db->query('SELECT * FROM ' . $this->sessions . ' WHERE token_hash = ?', [hash('sha256', $token)])->row();
    }

    public function bearer_token()
    {
        $header = '';
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $name) {
            if (!empty($_SERVER[$name])) {
                $header = $_SERVER[$name];
                break;
            }
        }
        return preg_match('/^Bearer\s+([0-9a-f]{64})$/iD', trim($header), $m) ? strtolower($m[1]) : '';
    }

    /**
     * The driver of the token in this request, checked with the current state of the account.
     * ['driver' => row, 'state' => ...] or ['error' => code, 'message' => text].
     */
    public function current_driver()
    {
        $session = $this->session_row($this->bearer_token());
        if (!$session) {
            return ['error' => 'login_required', 'message' => 'Please log in to continue.'];
        }
        if ($session->revoked_at !== null) {
            $messages = [
                'other_device' => 'You are logged in on another device. Please log in again.',
                'password' => 'Your password was changed. Please log in again.',
            ];
            return ['error' => 'session_ended', 'message' => isset($messages[$session->revoke_reason]) ? $messages[$session->revoke_reason] : 'Please log in again.'];
        }
        $idle = (int) $this->config->item('driver_session_idle_days');
        $time = $this->db->query(
            'SELECT expires_at > NOW() AND last_used_at > NOW() - INTERVAL ? DAY AS valid, last_used_at < NOW() - INTERVAL 10 MINUTE AS old FROM ' . $this->sessions . ' WHERE id = ?',
            [$idle, $session->id]
        )->row();
        if (!$time || !$time->valid) {
            return ['error' => 'session_expired', 'message' => 'Your session has expired. Please log in again.'];
        }
        $driver = $this->find($session->{$this->owner});
        if (!$driver) {
            return ['error' => 'login_required', 'message' => 'This account does not exist any more.'];
        }
        $state = $this->state($driver);
        if ($state === 'blocked' || $state === 'inactive') {
            return ['error' => $state, 'message' => $state === 'blocked'
                ? 'Your account is blocked. Please contact support.'
                : 'Your account is not active. Please wait for admin approval or contact support.'];
        }
        if ($time->old) {
            $this->db->query('UPDATE ' . $this->sessions . ' SET last_used_at = NOW() WHERE id = ?', [$session->id]);
        }
        return ['driver' => $driver, 'state' => $state, 'session' => (int) $session->id];
    }

    /** Is this the driver's own ride? With $or_open a ride without a driver is allowed too. */
    public function may_use_booking($driver_id, $booking_id, $or_open)
    {
        $row = $this->db->query('SELECT TRIM(IFNULL(assigned_for, 0)) + 0 AS owner FROM bookingdetails WHERE id = ?', [(int) $booking_id])->row();
        return $row && ($row->owner == $driver_id || ($or_open && $row->owner == 0));
    }

    // ---------------------------------------------------------------- limits

    /**
     * Checks the OTP that the customer tells the driver at the start and the end of a ride.
     * Returns '' when it is right. The tries are counted in the database before the check,
     * so more requests or another login do not give more tries.
     */
    public function ride_otp_error($driver_id, $booking_id, $stored, $given)
    {
        $given = is_string($given) ? trim($given) : '';
        if (!preg_match('/^[0-9]{4}$/D', $given)) {
            return 'OTP invalid';
        }
        $window = (int) $this->config->item('ride_otp_window');
        $locked = 'Too many wrong OTP entries. Please try again after ' . (int) ceil($window / 60) . ' minutes.';

        $driver_try = $this->hit('ride_otp_driver:' . (int) $driver_id, (int) $this->config->item('ride_otp_driver_per_hour'), 3600);
        if (!$driver_try) {
            return 'Too many wrong OTP entries. Please try again later.';
        }
        $booking_key = 'ride_otp:' . (int) $booking_id;
        if (!$this->hit($booking_key, (int) $this->config->item('ride_otp_wrong'), $window)) {
            $this->delete_attempts('id = ?', [$driver_try]);
            return $locked;
        }
        if (!hash_equals(trim((string) $stored), $given)) {
            return 'OTP invalid';
        }
        $this->delete_attempts('id = ?', [$driver_try]);
        $this->forget($booking_key);
        return '';
    }

    /** Counts one try. Returns its id, or 0 when there were more than $limit in the last $seconds. */
    protected function hit($key, $limit, $seconds)
    {
        $hash = hash('sha256', $key);
        $this->db->query('INSERT INTO ' . $this->attempts . ' (attempt_key, created_at) VALUES (?, NOW())', [$hash]);
        $id = $this->db->insert_id();
        // Tries after the limit are not kept, so the wait does not start again with each one
        $count = $this->db->query('SELECT COUNT(*) AS n FROM ' . $this->attempts . ' WHERE attempt_key = ? AND created_at > NOW() - INTERVAL ? SECOND AND id <= ?', [$hash, (int) $seconds, $id])->row()->n;
        if ($count > $limit) {
            $this->db->query('DELETE FROM ' . $this->attempts . ' WHERE id = ?', [$id]);
            return 0;
        }
        if (random_int(1, 200) === 1) {
            $this->delete_attempts('created_at < NOW() - INTERVAL 1 DAY');
        }
        return $id;
    }

    /** By id, so that requests at the same moment lock the rows in the same order. */
    private function delete_attempts($where, $values = [])
    {
        $rows = $this->db->query('SELECT id FROM ' . $this->attempts . " WHERE $where ORDER BY id LIMIT 1000", $values)->result();
        foreach ($rows as $row) {
            $this->db->delete($this->attempts, ['id' => $row->id]);
        }
    }

    protected function forget($key)
    {
        $this->delete_attempts('attempt_key = ?', [hash('sha256', $key)]);
    }
}
