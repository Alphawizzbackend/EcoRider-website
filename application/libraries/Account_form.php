<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once FCPATH . 'api/application/libraries/Input_rules.php';

/**
 * Checks the customer and driver forms of the panel on the server, with the same rules as the apps.
 * When an account is edited, a stored value may stay as it is: only new and changed values are checked.
 */
class Account_form
{
    private $rules = array(
        'userdetails' => array('fields' => array(
            'username' => 'name|required|column=username|label=name',
            'mobile' => 'mobile|required|column=mobile|label=mobile number',
            'email' => 'email|max=50|clear|column=email|label=email address',
            'dob' => 'birth_date|clear|column=dob|label=date of birth',
        )),
        'driver_details' => array('fields' => array(
            'user_name' => 'name|required|column=user_name|label=name',
            'phone' => 'mobile|required|column=phone|label=mobile number',
            'email' => 'email|clear|column=email|label=email address',
            'dob' => 'birth_date|required|min_age=18|column=dob|label=date of birth',
            'license_no' => 'licence|required|column=license_no|label=licence number',
            'driving_expire' => 'expiry_date|required|column=driving_expire|label=licence expiry date',
            'driving_exp' => 'int|required|min=0|max=60|column=driving_exp|label=driving experience',
            'address' => 'address|required|column=address|label=address',
            'region' => 'place|digits|required|column=region|label=region',
            'state' => 'place|required|column=state|label=state',
            'city' => 'place|required|column=city|label=city',
            'pin_code' => 'pin_code|required|column=pin_code|label=PIN code',
            'emergency_contact1' => 'mobile|clear|column=emergency_contact1|label=first emergency number',
            'emergency_contact2' => 'mobile|clear|column=emergency_contact2|label=second emergency number',
            'emergency_contact1_email' => 'email|clear|column=emergency_contact1_email|label=first emergency email address',
            'emergency_contact2_email' => 'email|clear|column=emergency_contact2_email|label=second emergency email address',
            'bank_name' => 'place|digits|required|column=bank_name|label=bank name',
            'account_number' => 'account_number|required|column=account_number|label=account number',
            'ifsc_code' => 'ifsc|required|column=ifsc_code|label=IFSC code',
            'upi_id' => 'upi|clear|column=upi_id|label=UPI ID',
        )),
    );

    /**
     * @param string $table userdetails or driver_details
     * @param array $data The form; its values are cleaned
     * @param int $id The edited account, 0 for a new one
     * @return string An error message, or ''
     */
    public function error($table, &$data, $id = 0)
    {
        $db = get_instance()->db;
        foreach ($data as $name => $value) {
            $clean = Input_rules::clean($name, $value);
            if ($clean === null && $value !== null) {
                return Input_rules::INVALID;
            }
            $data[$name] = $clean;
        }

        $stored = null;
        if ($id) {
            $stored = $db->query("SELECT * FROM $table WHERE id = ?", array((int) $id))->row_array();
            if (!$stored) {
                return 'This account does not exist any more.';
            }
        }
        $rules = new Input_rules();
        list($values, $errors) = $rules->check($this->rules[$table], $data, $stored);
        if ($errors) {
            return str_replace('You must be at least', 'The driver must be at least', reset($errors));
        }

        $phone = $table === 'userdetails' ? 'mobile' : 'phone';
        foreach (array($phone => 'Mobile No. Already Exists', 'email' => 'This email address already belongs to another account.') as $column => $message) {
            $value = isset($values[$column]) ? $values[$column] : '';
            if ($value === '' || ($stored && $value === (string) $stored[$column])) {
                continue;
            }
            if ($db->query("SELECT 1 FROM $table WHERE TRIM($column) = ? AND id <> ? LIMIT 1", array($value, (int) $id))->num_rows() > 0) {
                return $message;
            }
        }

        $data = array_intersect_key($values, $data) + $data;
        return '';
    }
}
