<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Customer passwords and the customer session of the old website.
 * The API has the same rules in api/application/models/Customer_auth_model.php and uses the same tables.
 * A forgotten password is only reset through the API: OTP first, then the new password.
 */

/** New passwords are password_hash() values; the md5 of older accounts still works. */
function customer_password_matches($password, $stored)
{
    $password = is_string($password) ? $password : '';
    $usable = is_string($stored) && !empty(password_get_info($stored)['algo']);
    // Always one slow check, so that the time does not show whether the account exists
    $matches = password_verify($password, $usable ? $stored : '$2y$10$As8nHXKCXl9lEwqkiE9VkeLt4Zc6JpOT2/5wEuGBQtCKL3QnSHSQe');
    if (is_string($stored) && preg_match('/^[0-9a-f]{32}$/D', $stored)) {
        return $password !== '' && hash_equals($stored, md5($password));
    }
    return $usable && $matches;
}

/** Null, or why this password cannot be used. */
function customer_password_error($password, $email = '')
{
    if (!is_string($password) || strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (strlen($password) > 72 || strpos($password, "\0") !== false) {
        return 'Password must not be longer than 72 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    $lower = strtolower($password);
    if (($email !== '' && $lower === strtolower($email)) || in_array($lower, array('password1', 'password12', 'password123', 'qwerty123', 'abcd1234', 'abc12345', '1234abcd'), true)) {
        return 'This password is too easy to guess. Please choose another one.';
    }
    return null;
}

/** Stores a new password and logs the customer out of the app on every device. */
function customer_set_password($id, $password)
{
    $CI =& get_instance();
    $CI->db->query('UPDATE userdetails SET password = ?, new_password = NULL WHERE id = ?', array(password_hash($password, PASSWORD_DEFAULT), (int) $id));
    $CI->db->query("UPDATE customer_sessions SET revoked_at = NOW(), revoke_reason = 'password' WHERE customer_id = ? AND revoked_at IS NULL", array((int) $id));
    $CI->db->query('UPDATE customer_auth_otps SET consumed_at = IFNULL(consumed_at, NOW()), grant_used_at = IF(grant_hash IS NULL, NULL, IFNULL(grant_used_at, NOW())) WHERE customer_id = ?', array((int) $id));
}

/** Counts one try in the table of the API. False when there were more than $limit in the last $seconds. */
function customer_try_allowed($key, $limit = 5, $seconds = 900)
{
    $CI =& get_instance();
    $hash = hash('sha256', $key);
    $CI->db->query('INSERT INTO customer_auth_attempts (attempt_key, created_at) VALUES (?, NOW())', array($hash));
    $id = $CI->db->insert_id();
    $count = $CI->db->query('SELECT COUNT(*) AS n FROM customer_auth_attempts WHERE attempt_key = ? AND created_at > NOW() - INTERVAL ? SECOND AND id <= ?', array($hash, (int) $seconds, $id))->row()->n;
    if ($count > $limit) {
        $CI->db->query('DELETE FROM customer_auth_attempts WHERE id = ?', array($id));
        return false;
    }
    return true;
}

function customer_tries_clear($key)
{
    $CI =& get_instance();
    $rows = $CI->db->query('SELECT id FROM customer_auth_attempts WHERE attempt_key = ? ORDER BY id', array(hash('sha256', $key)))->result();
    foreach ($rows as $row) {
        $CI->db->query('DELETE FROM customer_auth_attempts WHERE id = ?', array($row->id));
    }
}

/** Changes with every new password, so older website sessions stop working. */
function customer_session_key($row)
{
    return substr(hash('sha256', $row->id . '|' . $row->password), 0, 24);
}

function customer_session_start($row)
{
    $CI =& get_instance();
    $CI->session->set_userdata(array('customer_id' => $row->id, 'customer_key' => customer_session_key($row)));
}

/** The account of the logged-in website customer, or null. Never uses a name or an id from the request. */
function customer_session_row()
{
    $CI =& get_instance();
    $id = (int) $CI->session->userdata('customer_id');
    if ($id <= 0 || $CI->session->userdata('type') !== 'user') {
        return null;
    }
    $row = $CI->db->query('SELECT * FROM userdetails WHERE id = ?', array($id))->row();
    if (!$row || $row->is_active != 1 || !hash_equals(customer_session_key($row), (string) $CI->session->userdata('customer_key'))) {
        return null;
    }
    return $row;
}
