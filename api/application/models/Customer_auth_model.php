<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'models/Driver_auth_model.php';

/**
 * Customer login, sessions, one-time codes and passwords: the driver code with the customer tables.
 * Differences: old md5 passwords still work once and are then replaced, and a customer may be
 * logged in on several devices.
 */
class Customer_auth_model extends Driver_auth_model
{
    protected $accounts = 'userdetails';
    protected $sessions = 'customer_sessions';
    protected $otps = 'customer_auth_otps';
    protected $attempts = 'customer_auth_attempts';
    protected $owner = 'customer_id';
    protected $phone_column = 'mobile';
    protected $otp_text = 'customer_otp_text';
    protected $email_subject = 'Your EcoRider OTP';
    protected $single_device = false;

    public function __construct()
    {
        parent::__construct();
        $this->config->load('customer_auth', FALSE, TRUE);
    }

    protected function rows($where, $value)
    {
        return $this->db->query(
            "SELECT d.*, d.mobile AS phone, 0 AS is_block, 0 AS rejected FROM userdetails d WHERE $where ORDER BY d.id",
            [$value]
        )->result();
    }

    public function login_refusal($customer)
    {
        return $customer->is_active == 1 ? null : 'Inactive user. Please wait for at least 2 hours. It will be activated by the administrator.';
    }

    protected function password_matches($password, $stored)
    {
        $matches = parent::password_matches($password, $stored); // always runs, so the time does not show an md5 password
        if (is_string($stored) && preg_match('/^[0-9a-f]{32}$/D', $stored)) {
            // The md5 of '' was stored when there was no password
            return (string) $password !== '' && hash_equals($stored, md5((string) $password));
        }
        return $matches;
    }

    /** Older code also kept a readable copy of the password. It goes away with the old password. */
    protected function password_columns($password)
    {
        return ['password' => $this->hash_password($password), 'new_password' => null];
    }

    /** The customer may still be logged in on another phone, which then keeps its notifications. */
    protected function forget_device($session)
    {
        $other = $this->db->query('SELECT 1 FROM customer_sessions WHERE customer_id = ? AND revoked_at IS NULL AND expires_at > NOW() LIMIT 1', [$session->customer_id])->row();
        if (!$other) {
            $this->db->where('id', $session->customer_id)->update('userdetails', ['device_id' => '']);
        }
    }

    /**
     * Deletes the personal data and ends every login. The row with its number stays, because the rides,
     * payments and wallet entries point to it. The admin panel does the same: Model_admin::close_customer().
     */
    public function close_account($id)
    {
        $empty = array_fill_keys(['mobile', 'email', 'gender', 'dob', 'anniversary_date', 'password', 'new_password', 'rc_number', 'emergency_contact1', 'emergency_contact2', 'emergency_contact1_email', 'emergency_contact2_email', 'address', 'license_number', 'pickupadd', 'device_id', 'user_gcm_code', 'otp', 'user_image', 'license_front_image', 'license_back_image', 'referral_code', 'friends_code', 'latitude', 'longnitute', 'car_no', 'car_model', 'bank_name', 'account_number', 'ifsc_code'], null);
        $this->db->trans_start();
        $this->lock_account($id);
        $this->db->where('id', (int) $id)->update('userdetails', $empty + ['username' => 'Deleted user', 'user_status' => 'Deleted', 'is_active' => 0]);
        $this->db->delete('user_address', ['user_id' => (int) $id]);
        $this->end_sessions($id, 'deleted');
        $this->db->trans_complete();
        return $this->db->trans_status() !== FALSE;
    }

    /** Checks the current password of a logged-in customer. Null, or the error. */
    public function current_password_error($customer, $password)
    {
        $window = (int) $this->config->item('driver_login_window');
        if (!$this->hit('current:' . $customer->id, $this->config->item('driver_login_wrong'), $window)) {
            return 'Too many wrong attempts. Please try again after ' . ceil($window / 60) . ' minutes.';
        }
        if (!is_string($password) || !$this->password_matches($password, $customer->password)) {
            return 'The old password is not correct.';
        }
        $this->forget('current:' . $customer->id);
        return null;
    }

    /** The account as the app gets it after a login. */
    public function public_data($customer)
    {
        $data = clone $customer;
        unset($data->phone, $data->is_block, $data->rejected, $data->password, $data->new_password, $data->otp);
        return $data;
    }
}
