<?php
defined('BASEPATH') or exit('No direct script access allowed');

// SOS alert settings. Every value comes from the server environment; never write credentials here.
// Alerts stay off until SOS_ALERTS_ENABLED=1, and an unset channel is reported as not configured.
$sos_env = function ($name, $default = '') {
    $value = getenv($name);
    return ($value === false || trim($value) === '') ? $default : trim($value);
};

$config['sos_alerts_enabled'] = $sos_env('SOS_ALERTS_ENABLED') === '1';

$config['sos_admin_phone'] = $sos_env('SOS_ADMIN_PHONE');
$config['sos_admin_email'] = $sos_env('SOS_ADMIN_EMAIL');

// SMS gateway: a form POST to SOS_SMS_URL (https). SOS_SMS_FIELDS is a JSON object of the
// gateway's own field names, where {to} and {message} are replaced for each message.
// SOS_SMS_SUCCESS is a regular expression, without delimiters, that the reply to an accepted message matches.
$config['sos_sms_url'] = $sos_env('SOS_SMS_URL');
$config['sos_sms_fields'] = json_decode($sos_env('SOS_SMS_FIELDS', '{}'), true);
$config['sos_sms_auth'] = $sos_env('SOS_SMS_AUTH'); // optional "user:password" for basic auth
$config['sos_sms_success'] = $sos_env('SOS_SMS_SUCCESS');

$config['sos_smtp_host'] = $sos_env('SOS_SMTP_HOST');
$config['sos_smtp_port'] = (int) $sos_env('SOS_SMTP_PORT', '587');
$config['sos_smtp_user'] = $sos_env('SOS_SMTP_USER');
$config['sos_smtp_pass'] = $sos_env('SOS_SMTP_PASS');
$config['sos_smtp_crypto'] = $sos_env('SOS_SMTP_CRYPTO'); // tls, ssl or empty
$config['sos_email_from'] = $sos_env('SOS_EMAIL_FROM');

$config['sos_duplicate_seconds'] = 90;  // a repeat within this time joins the existing alert
$config['sos_max_attempts'] = 5;        // per recipient, over all retries
$config['sos_retry_minutes'] = 30;      // the retry command ignores older alerts
$config['sos_send_timeout'] = 4;        // seconds for one send
$config['sos_request_budget'] = 12;     // seconds of sending inside one app request
