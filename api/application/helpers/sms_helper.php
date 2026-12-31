<?php
defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('send_sms')) {
    /**
     * Send one SMS through the gateway set in config/sos.php, or through the one in $settings
     * (url, fields, auth, success and timeout, see config/driver_auth.php).
     * Returns ['status' => 'sent'|'failed'|'skipped', 'ref' => ?string, 'error' => ?string].
     * 'sent' only means that the gateway accepted the message. Error texts hold no credentials.
     */
    function send_sms($to, $message, $settings = null)
    {
        if ($settings === null) {
            $CI = &get_instance();
            $CI->config->load('sos', FALSE, TRUE);
            $settings = [
                'url' => $CI->config->item('sos_sms_url'),
                'fields' => $CI->config->item('sos_sms_fields'),
                'auth' => $CI->config->item('sos_sms_auth'),
                'success' => $CI->config->item('sos_sms_success'),
                'timeout' => $CI->config->item('sos_send_timeout'),
            ];
        }

        $url = (string) $settings['url'];
        $fields = $settings['fields'];
        $success = (string) $settings['success'];

        if ($url === '' || !is_array($fields) || !$fields || $success === '') {
            return ['status' => 'skipped', 'ref' => null, 'error' => 'sms_not_configured'];
        }
        $loopback = in_array(parse_url($url, PHP_URL_HOST), ['127.0.0.1', 'localhost'], true);
        if (stripos($url, 'https://') !== 0 && !$loopback) {
            return ['status' => 'skipped', 'ref' => null, 'error' => 'sms_url_must_be_https'];
        }

        foreach ($fields as $name => $value) {
            $fields[$name] = strtr((string) $value, ['{to}' => $to, '{message}' => $message]);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $settings['timeout'],
        ]);
        $auth = (string) $settings['auth'];
        if ($auth !== '') {
            curl_setopt($ch, CURLOPT_USERPWD, $auth);
        }
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $errno) {
            return ['status' => 'failed', 'ref' => null, 'error' => 'sms_transport_' . $errno];
        }
        if ($http < 200 || $http > 299) {
            return ['status' => 'failed', 'ref' => null, 'error' => 'sms_http_' . $http];
        }
        if (@preg_match('~' . str_replace('~', '\~', $success) . '~i', $body) !== 1) {
            return ['status' => 'failed', 'ref' => null, 'error' => 'sms_not_accepted'];
        }
        return ['status' => 'sent', 'ref' => substr(trim($body), 0, 120), 'error' => null];
    }
}
