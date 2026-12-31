<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Checks what the apps send, before an endpoint runs. REST_Controller::_remap() calls it for every request.
 * Which field needs which rule is in config/input_rules.php. The apps use the same rules:
 * eco_rider_user/lib/Helper/validators.dart and eco_rider_driver/lib/utils/validators.dart.
 */
class Input_rules
{
    const MAX_LENGTH = 10000;
    const MAX_FILES = 5;
    const MAX_FILE_BYTES = 10485760; // 10 MB
    const INVALID = 'Some of the information could not be read. Please check it and try again.';

    // ---------------------------------------------------------------- every request

    /**
     * One value of a request: a single text without surrounding spaces and invisible characters.
     * Returns null when it cannot be used at all.
     */
    public static function clean($name, $value)
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }
        if (!is_string($value) || strlen($value) > self::MAX_LENGTH || !preg_match('//u', $value)) {
            return null;
        }
        // A password may contain anything, and tokens and signatures must stay as they are
        if (preg_match('/password|token|signature/i', $name)) {
            return $value;
        }
        // Zero width joiners (U+200C, U+200D) stay: some languages and emojis need them
        $value = preg_replace('/[\x{00}-\x{08}\x{0B}\x{0C}\x{0E}-\x{1F}\x{7F}-\x{9F}\x{AD}\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{2066}-\x{2069}\x{FEFF}]/u', '', $value);
        return trim(preg_replace('/\p{Zs}/u', ' ', $value));
    }

    /** Returns an error message, or '' when every picture may be used. */
    public static function files_error($files, $allow_webp = false)
    {
        $types = $allow_webp ? ['jpg', 'jpeg', 'png', 'gif', 'webp'] : ['jpg', 'jpeg', 'png', 'gif'];
        foreach ($files as $file) {
            $errors = (array) $file['error'];
            if (count($errors) > self::MAX_FILES) {
                return 'You can send at most ' . self::MAX_FILES . ' pictures at a time.';
            }
            foreach ($errors as $key => $error) {
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $size = is_array($file['size']) ? $file['size'][$key] : $file['size'];
                $path = is_array($file['tmp_name']) ? $file['tmp_name'][$key] : $file['tmp_name'];
                $name = is_array($file['name']) ? $file['name'][$key] : $file['name'];
                if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > self::MAX_FILE_BYTES) {
                    return 'The picture is too large. It can have up to 10 MB.';
                }
                if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_string($name) || $size <= 0) {
                    return 'The picture could not be uploaded. Please choose it again.';
                }
                if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $types, true) || @getimagesize($path) === false) {
                    return 'Please choose a JPG or PNG picture.';
                }
            }
        }
        return '';
    }

    // ---------------------------------------------------------------- fields of one endpoint

    /**
     * @param array $rules From config/input_rules.php
     * @param array $values The request
     * @param array|null $stored The stored row of the account whose profile is saved
     * @return array [values to change, errors by field]
     */
    public function check($rules, $values, $stored = null)
    {
        $change = $errors = [];
        foreach ($rules['fields'] as $field => $rule) {
            list($type, $options) = $this->parse($rule);
            $given = array_key_exists($field, $values) ? $values[$field] : null;
            $value = trim((string) $given);
            if ($value === 'null' || $value === 'undefined') { // the apps send these words for "nothing"
                $value = '';
            }
            $label = isset($options['label']) ? $options['label'] : str_replace('_', ' ', $field);
            $required = isset($options['required']);

            if ($stored !== null) {
                $old = (string) (isset($stored[$options['column']]) ? $stored[$options['column']] : '');
                $cleared = $given !== null && $value === '' && isset($options['clear']);
                // Nothing sent, or still the stored value: it stays exactly as it is, also when it does not fit today's rules
                if (!$cleared && ($given === null || $this->same($type, $value, $old) || ($value === '' && !($required && $given !== null)))) {
                    $change[$field] = $old;
                    continue;
                }
            }
            if ($value === '') {
                if ($required) {
                    $errors[$field] = 'Please enter the ' . $label . '.';
                    if (in_array($type, ['choice', 'birth_date', 'expiry_date', 'date', 'time', 'city', 'id'], true)) {
                        $errors[$field] = 'Please select the ' . $label . '.';
                    }
                } elseif (isset($options['default'])) {
                    $change[$field] = $options['default'];
                } elseif ($given !== null) {
                    $change[$field] = '';
                }
                continue;
            }
            list($result, $error) = $this->{'is_' . $type}($value, $options, $label);
            if ($error !== '') {
                $errors[$field] = $error;
            } else {
                $change[$field] = $result;
            }
        }
        foreach (isset($rules['positions']) ? $rules['positions'] : [] as $pair) {
            list($lat, $lng) = $pair;
            $values_now = $change + $values;
            if (!isset($errors[$lat], $errors[$lng]) && isset($values_now[$lat], $values_now[$lng])
                && !isset($errors[$lat]) && !isset($errors[$lng])
                && (($values_now[$lat] === '') !== ($values_now[$lng] === '')
                    || ($values_now[$lat] !== '' && (float) $values_now[$lat] == 0 && (float) $values_now[$lng] == 0))) {
                $errors[$lat] = 'The position is not valid. Please choose the place again.';
            }
        }
        if (isset($rules['emergency'])) {
            $errors += $this->emergency_errors($rules['emergency'], $change + $values, $errors, $stored, $rules['fields']);
        }
        return [$change, $errors];
    }

    /** "name|required|max=50" gives ['name', ['required' => '1', 'max' => '50']] */
    private function parse($rule)
    {
        $parts = explode('|', $rule);
        $type = array_shift($parts);
        $options = [];
        foreach ($parts as $part) {
            $pair = explode('=', $part, 2);
            $options[$pair[0]] = isset($pair[1]) ? $pair[1] : '1';
        }
        return [$type, $options];
    }

    private function same($type, $value, $old)
    {
        $old = trim($old);
        if ($type === 'birth_date' || $type === 'expiry_date') {
            return $value === substr($old, 0, 10);
        }
        if ($type === 'mobile') {
            return $value === $old || ($this->digits($value) !== '' && $this->digits($value) === $this->digits($old));
        }
        return $value === $old || ($type === 'choice' && strcasecmp($value, $old) === 0);
    }

    /** The emergency numbers get the SOS message, so they must be different people. Only for new or changed numbers. */
    private function emergency_errors($emergency, $values, $errors, $stored, $fields)
    {
        $found = [];
        $own = isset($values[$emergency['own']]) ? $this->digits($values[$emergency['own']]) : '';
        $seen = [];
        foreach ($emergency['numbers'] as $field) {
            $number = isset($values[$field]) ? $this->digits($values[$field]) : '';
            if ($number === '' || isset($errors[$field])) {
                continue;
            }
            $options = $this->parse($fields[$field])[1];
            $changed = $stored === null || $this->digits(isset($stored[$options['column']]) ? $stored[$options['column']] : '') !== $number;
            if ($changed && $number === $own) {
                $found[$field] = 'The emergency contact cannot be your own mobile number.';
            } elseif (isset($seen[$number]) && ($changed || $seen[$number][1])) {
                $found[$changed ? $field : $seen[$number][0]] = 'Please enter two different emergency contact numbers.';
            }
            $seen[$number] = [$field, $changed];
        }
        return $found;
    }

    // ---------------------------------------------------------------- the rules: each returns [value, error]

    private function is_name($value, $options, $label)
    {
        $value = str_replace(["\u{2019}", "\u{2018}"], "'", preg_replace('/\s+/u', ' ', $value));
        $length = mb_strlen($value, 'UTF-8');
        if ($length < 2 || $length > 50) {
            return ['', 'The ' . $label . ' must have 2 to 50 letters.'];
        }
        if (!preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M} .'-]*$/uD", $value)) {
            return ['', 'The ' . $label . ' can contain only letters, spaces, dots, hyphens and apostrophes.'];
        }
        return $this->storable($value, $label);
    }

    private function is_mobile($value, $options, $label)
    {
        $digits = $this->digits($value);
        return preg_match('/^[6-9][0-9]{9}$/D', $digits) ? [$digits, ''] : ['', 'Please enter a valid 10 digit ' . $label . '.'];
    }

    private function is_email($value, $options, $label)
    {
        $max = isset($options['max']) ? (int) $options['max'] : 100;
        if (strlen($value) > $max) {
            return ['', 'The ' . $label . ' can have up to ' . $max . ' characters.'];
        }
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? [$value, ''] : ['', 'Please enter a valid ' . $label . '.'];
    }

    private function is_date($value, $options, $label)
    {
        $ok = preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && $m[1] >= 1900 && $m[1] <= 2100;
        return $ok ? [$value, ''] : ['', 'Please select a valid ' . $label . '.'];
    }

    private function is_birth_date($value, $options, $label)
    {
        list($date, $error) = $this->is_date($value, $options, $label);
        if ($error === '' && $date > $this->today()) {
            return ['', 'The ' . $label . ' cannot be in the future.'];
        }
        if ($error === '' && isset($options['min_age'])
            && $date > (new DateTime('-' . (int) $options['min_age'] . ' years', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d')) {
            return ['', 'You must be at least ' . (int) $options['min_age'] . ' years old.'];
        }
        return [$date, $error];
    }

    private function is_expiry_date($value, $options, $label)
    {
        list($date, $error) = $this->is_date($value, $options, $label);
        if ($error === '' && $date < $this->today()) {
            return ['', 'This licence has expired. Please select a valid ' . $label . '.'];
        }
        if ($error === '' && $date > (new DateTime('+40 years', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d')) {
            return ['', 'Please select a valid ' . $label . '.'];
        }
        return [$date, $error];
    }

    private function is_time($value, $options, $label)
    {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?( ?[AaPp][Mm])?$/D', $value) && strtotime('2000-01-01 ' . $value) !== false
            ? [$value, ''] : ['', 'Please select a valid ' . $label . '.'];
    }

    // Older cards have other formats, so the exact pattern of new licences is not required
    private function is_licence($value, $options, $label)
    {
        $value = strtoupper(preg_replace('#[\s/-]+#', '', $value));
        $ok = preg_match('/^[A-Z0-9]{8,20}$/D', $value) && preg_match_all('/[0-9]/', $value) >= 4;
        return $ok ? [$value, ''] : ['', 'Please enter a valid ' . $label . '.'];
    }

    private function is_int($value, $options, $label)
    {
        if (!preg_match('/^[0-9]{1,9}$/D', $value) || (int) $value < (int) $options['min'] || (int) $value > (int) $options['max']) {
            return ['', 'The ' . $label . ' must be a whole number from ' . $options['min'] . ' to ' . $options['max'] . '.'];
        }
        return [(string) (int) $value, ''];
    }

    private function is_decimal($value, $options, $label)
    {
        $ok = preg_match('/^[0-9]{1,9}(\.[0-9]{1,15})?$/D', $value) && (float) $value <= (float) $options['max'];
        return $ok ? [$value, ''] : ['', 'The ' . $label . ' is not valid.'];
    }

    private function is_address($value, $options, $label)
    {
        $length = mb_strlen($value, 'UTF-8');
        if ($length < 5 || $length > 300) {
            return ['', 'The ' . $label . ' must have 5 to 300 characters.'];
        }
        if (preg_match_all('/\p{L}/u', $value) < 3 || preg_match('/[<>]/', $value)) {
            return ['', 'Please enter a complete ' . $label . '.'];
        }
        return $this->storable($value, $label);
    }

    private function is_place($value, $options, $label)
    {
        $length = mb_strlen($value, 'UTF-8');
        if ($length < 2 || $length > 60 || !preg_match("#^(?=.*\\p{L})[\\p{L}\\p{M}\\p{Nd} .,&'()/-]+$#uD", $value)
            || (!isset($options['digits']) && preg_match('/\p{Nd}/u', $value))) {
            return ['', 'Please enter a valid ' . $label . '.'];
        }
        return $this->storable($value, $label);
    }

    private function is_pin_code($value, $options, $label)
    {
        $value = str_replace(' ', '', $value);
        return preg_match('/^[1-9][0-9]{5}$/D', $value) ? [$value, ''] : ['', 'Please enter a valid 6 digit ' . $label . '.'];
    }

    private function is_account_number($value, $options, $label)
    {
        $value = preg_replace('/(?<=[0-9])[ -]+(?=[0-9])/', '', $value);
        $ok = preg_match('/^[0-9]{9,18}$/D', $value) && !preg_match('/^(.)\1+$/D', $value);
        return $ok ? [$value, ''] : ['', 'Please enter a valid ' . $label . ' (9 to 18 digits).'];
    }

    private function is_ifsc($value, $options, $label)
    {
        $value = strtoupper(str_replace(' ', '', $value));
        return preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/D', $value) ? [$value, ''] : ['', 'Please enter a valid ' . $label . ', for example SBIN0001234.'];
    }

    private function is_upi($value, $options, $label)
    {
        $ok = strlen($value) <= 100 && preg_match('/^[A-Za-z0-9._-]{2,}@[A-Za-z][A-Za-z0-9.-]+$/D', $value);
        return $ok ? [$value, ''] : ['', 'Please enter a valid ' . $label . ', for example name@bank.'];
    }

    private function is_choice($value, $options, $label)
    {
        foreach (explode(',', $options['of']) as $choice) {
            if (strcasecmp($choice, $value) === 0) {
                return [$value, ''];
            }
        }
        return ['', 'Please select a valid ' . $label . '.'];
    }

    private function is_code($value, $options, $label)
    {
        $max = (int) $options['max'];
        $ok = mb_strlen($value, 'UTF-8') <= $max && preg_match('/^[A-Za-z0-9_-]+$/D', $value);
        return $ok ? [$value, ''] : ['', 'Invalid ' . $label . '.'];
    }

    private function is_text($value, $options, $label)
    {
        $length = mb_strlen($value, 'UTF-8');
        if ($length > (int) $options['max']) {
            return ['', 'The ' . $label . ' can have up to ' . $options['max'] . ' characters.'];
        }
        if ((isset($options['min']) && $length < (int) $options['min']) || (isset($options['western']) && self::western($value) !== $value)) {
            return ['', 'Please enter a valid ' . $label . '.'];
        }
        return [$value, ''];
    }

    private function is_id($value, $options, $label)
    {
        return preg_match('/^[0-9]{1,10}$/D', $value) && (int) $value > 0 ? [$value, ''] : ['', 'Please select a valid ' . $label . '.'];
    }

    private function is_city($value, $options, $label)
    {
        list($id, $error) = $this->is_id($value, $options, $label);
        if ($error === '' && get_instance()->db->where('id', (int) $id)->count_all_results('city') == 0) {
            $error = 'Please select a valid ' . $label . '.';
        }
        return [$id, $error];
    }

    private function is_latitude($value, $options, $label)
    {
        return $this->coordinate($value, 90);
    }

    private function is_longitude($value, $options, $label)
    {
        return $this->coordinate($value, 180);
    }

    private function coordinate($value, $limit)
    {
        $ok = strlen($value) <= 40 && is_numeric($value) && abs((float) $value) <= $limit;
        return $ok ? [$value, ''] : ['', 'The position is not valid. Please choose the place again.'];
    }

    // Start and size of a list are never refused: a wrong number gives the usual list
    private function is_list_number($value, $options, $label)
    {
        if (!preg_match('/^[0-9]{1,9}$/D', $value) || (int) $value < (int) $options['min']) {
            return [$options['default'], ''];
        }
        return [(string) min((int) $value, (int) $options['max']), ''];
    }

    // ---------------------------------------------------------------- helpers

    /** The columns for names and addresses keep only western letters. Others would be stored as "????". */
    private function storable($value, $label)
    {
        return self::western($value) === $value ? [$value, ''] : ['', 'Please write the ' . $label . ' in English letters.'];
    }

    /** The text without the characters that a latin1 column cannot keep */
    public static function western($text)
    {
        return preg_replace('/[^\x{09}\x{0A}\x{0D}\x{20}-\x{7E}\x{A0}-\x{FF}\x{20AC}\x{2013}\x{2014}\x{2018}\x{2019}\x{201C}\x{201D}\x{2022}\x{2026}]/u', '', (string) $text);
    }

    /** The reason for a cancellation as the database can keep it. A ride can always be cancelled, whatever the reason is. */
    public static function cancel_reason($reason)
    {
        $text = trim(preg_replace('/\s+/u', ' ', self::western($reason)));
        return preg_match('/[A-Za-z0-9\x{C0}-\x{FF}]/u', $text) ? mb_substr($text, 0, 350, 'UTF-8') : 'Reason written in another language';
    }

    /** 10 digits without +91, 0, spaces and hyphens; '' when there are other characters */
    private function digits($value)
    {
        $value = preg_replace('/[\s().-]+/', '', (string) $value);
        return preg_match('/^(?:\+?91|0)?([0-9]{10})$/D', $value, $m) ? $m[1] : '';
    }

    private function today()
    {
        return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
    }
}
