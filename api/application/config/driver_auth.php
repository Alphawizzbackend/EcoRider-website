<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Driver login. Both login methods (mobile + OTP, email + password) give the same kind of token,
 * and REST_Controller::_remap() checks that token with the lists below before an endpoint runs.
 */

// Every value comes from the server environment; never write credentials here.
$auth_env = function ($name, $default = '') {
    $value = getenv($name);
    return ($value === false || trim($value) === '') ? $default : trim($value);
};

// SMS gateway for the codes. Same form as the SOS_SMS_* values in config/sos.php.
$config['driver_otp_sms'] = [
    'url' => $auth_env('OTP_SMS_URL'),
    'fields' => json_decode($auth_env('OTP_SMS_FIELDS', '{}'), true),
    'auth' => $auth_env('OTP_SMS_AUTH'),
    'success' => $auth_env('OTP_SMS_SUCCESS'),
    'timeout' => 8,
];
// {otp} and {minutes} are replaced. In India this text must match the approved DLT template.
$config['driver_otp_text'] = $auth_env('OTP_SMS_TEXT', '{otp} is your EcoRider Driver OTP. It is valid for {minutes} minutes. Do not share it with anyone.');

// Optional: sends the password reset code by email when the driver enters an email address.
$config['driver_otp_smtp'] = [
    'smtp_host' => $auth_env('OTP_SMTP_HOST'),
    'smtp_port' => (int) $auth_env('OTP_SMTP_PORT', '587'),
    'smtp_user' => $auth_env('OTP_SMTP_USER'),
    'smtp_pass' => $auth_env('OTP_SMTP_PASS'),
    'smtp_crypto' => $auth_env('OTP_SMTP_CRYPTO'), // tls, ssl or empty
];
$config['driver_otp_email_from'] = $auth_env('OTP_EMAIL_FROM');

// LOCAL TESTING ONLY: the full path of a file that receives the codes instead of a real SMS or email.
// Works only for requests from this same computer. Never set it on a live server.
$config['driver_otp_outbox'] = $auth_env('DRIVER_OTP_OUTBOX');
// LOCAL TESTING ONLY: '1' also gives the code to the app, which shows it on the OTP page (field test_otp).
// Works only together with DRIVER_OTP_OUTBOX. Anyone could log in as anyone, so never set it on a live server.
$config['otp_show_in_app'] = $auth_env('OTP_SHOW_IN_APP') === '1';

$config['driver_otp_length'] = 6;
$config['driver_otp_minutes'] = 10;
$config['driver_otp_attempts'] = 5;          // wrong entries for one code
$config['driver_otp_cooldown'] = 60;         // seconds between two codes
$config['driver_otp_per_hour'] = 5;          // codes for one number or email
$config['driver_otp_wrong_per_hour'] = 15;   // wrong entries for one number or email, over all codes
$config['driver_login_wrong'] = 5;           // wrong passwords for one email ...
$config['driver_login_window'] = 900;        // ... within this many seconds
$config['ride_otp_wrong'] = 5;               // wrong start or end OTPs for one ride ...
$config['ride_otp_window'] = 900;            // ... within this many seconds
$config['ride_otp_driver_per_hour'] = 15;    // wrong ride OTPs of one driver, over all rides
// Many phones share one address on a mobile network, so these are high.
$config['driver_ip_codes_per_hour'] = 60;
$config['driver_ip_wrong'] = 100;            // wrong passwords or codes within driver_login_window
$config['driver_session_idle_days'] = 30;
$config['driver_session_max_days'] = 90;

// Plans for drivers are not part of the first release: nothing is shown and nothing can be bought.
// true switches them on later. That also needs the tables for plans, the Razorpay keys and the plan page in the app.
$config['driver_plans'] = false;

/*
 * Endpoints of the driver app. Everything is lower case, with the HTTP method.
 *
 * A listed endpoint needs a valid driver token. The driver_id of the request is always replaced
 * with the driver of the token. The options are:
 *   user_id   user_id also means the driver here, and is replaced too
 *   rejected  a driver with a rejected profile may use it, to correct the profile
 *   booking   'own': booking_id must be a ride of this driver; 'open': or a ride without a driver
 *   when      [field, value]: the token is only needed when this field has this value
 *   set       values that the request cannot change
 * 'public' needs no token.
 */
$config['driver_endpoints'] = [
    'driver/authentication' => [
        'send_otp_driver_post' => 'public',
        'verify_otp_driver_post' => 'public',
        'login_driver_post' => 'public',
        'forgot_password_driver_post' => 'public',
        'forgot_password_verify_driver_post' => 'public',
        'reset_password_driver_post' => 'public',
        'logout_post' => 'public', // ends the session of the token, if there is one
        'logout_user_post' => 'public',
        'get_setting_get' => 'public',
        'get_cabs_get' => 'public',
        'get_model_post' => 'public',
        'needhelpdriver_get' => 'public',

        'get_profile_driver_post' => ['user_id', 'rejected'],
        'update_driver_profile_post' => ['user_id', 'rejected'],
        'update_fcm_token_driver_post' => ['user_id', 'rejected'],
        'update_profile_post' => ['user_id'],
        'update_bank_details_post' => ['user_id'],
        'get_driver_details_post' => ['user_id'],
        'update_driver_online_post' => ['user_id'],
        'get_online_offline_post' => ['user_id'],
        'update_lat_lang_driver_post' => ['user_id'],
        'update_notification_post' => ['user_id'],
        'delete_driver_post' => ['user_id'],
        'home_address_post' => ['user_id'],
        'wallet_post' => ['user_id'],
        'create_plan_order_post' => ['user_id'],
        'plan_purchase_post' => ['user_id', 'set' => ['user_type' => 'driver']],
        'my_current_plan_post' => ['user_id', 'set' => ['user_type' => 'driver']],
        'get_subscriptionplans_post' => [],
        'driver_referral_history_post' => [],
        'minimum_balance_post' => [],
        'driver_bank_post' => [],
        'driver_get_bank_post' => [],
        'send_windraw_request_post' => [],
        'get_widrwwal_post' => [],
    ],
    'driver/payment' => [
        'page_get' => 'public',
        'cancel_ride_reason_post' => 'public',

        'accept_reject_driver_post' => [],
        'start_ride_post' => ['booking' => 'own'],
        'complete_ride_driver_post' => ['booking' => 'own'],
        'complete_rental_ride_post' => ['booking' => 'own'],
        'cancel_ride_user_driver_post' => ['booking' => 'own'],
        'update_driver_booking_status_post' => ['booking' => 'own'],
        'update_booking_status_images_post' => ['booking' => 'own'],
        'driver_latitude_logitude_post' => ['booking' => 'own'],
        'pickup_user_post' => ['booking' => 'own'],
        'get_single_booking_post' => ['booking' => 'open'],
        'get_booking_by_id_post' => [], // compares the driver itself
        'get_booking_details_post' => ['user_id'],
        'get_all_complete_post' => [],
        'get_all_complete_single_post' => [],
        'get_driver_booking_ride_post' => [],
        'get_todayride_post' => [],
        'count_noti_driver_post' => [],
        'noti_driver_list_post' => [],
        'clear_all_noti_post' => [],
        'get_review_post' => [],
        'addreviews_post' => [], // user_id is the customer
        'driver_sos_contact_post' => ['user_id', 'rejected'],
        'joining_incentive_list_post' => [],
        'get_incentive_driver_post' => [],
        'get_eligile_incetive_post' => [],
        'get_reffer_amount_get' => [],
        'all_amount_driver_post' => [],
        'all_amount_pending_driver_post' => [],
        'weekly_pay_out_driver_post' => [],
        'intercity_booking_driver_post' => [],
        'rental_bookint_by_driver_id_post' => [],
    ],
    'driver/walletv2' => [
        'balance_get' => [],
        'history_get' => [],
        'limits_get' => [],
        'balance_status_post' => [],
        'create_order_post' => [],
        'capture_payment_post' => [],
    ],
    'driver/contact' => [
        'contact_email_post' => ['user_id'],
        'get_support_lists_post' => ['user_id'],
    ],

    // Shared with the customer app: only the driver endpoints are listed.
    'authentication' => [
        'earnings_summary_post' => [],
        'ride_history_post' => [],
        'download_report_post' => [],
        'api_driverupdateprofile_post' => [],
        'create_conversation_post' => ['user_id', 'when' => ['user_type', 'driver']],
        'getconversation_post' => ['user_id', 'when' => ['user_type', 'driver']],
    ],
    'payment' => [
        'driver_last_lat_lang_post' => ['booking' => 'own'],
    ],
    'sos' => [
        'trigger_driver_post' => ['user_id', 'rejected'],
        'trigger_post' => ['user_id', 'rejected', 'when' => ['user_type', 'driver']],
    ],
];

// In these controllers an endpoint that is not listed above is switched off. No app uses the others:
// they include old logins, and changes to any account without a login.
$config['driver_only_controllers'] = [
    'driver/authentication', 'driver/payment', 'driver/walletv2', 'driver/wallet', 'driver/contact',
    'driver/razorpayorder', 'driver/users', 'driver/login', 'driver/sociallogin',
];
