<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Customer login. The limits, the SMS gateway and the session times are the ones of config/driver_auth.php.
 */

// {otp} and {minutes} are replaced. In India this text must match the approved DLT template.
$customer_otp_text = getenv('OTP_SMS_TEXT_CUSTOMER');
$config['customer_otp_text'] = trim((string) $customer_otp_text) !== ''
    ? trim($customer_otp_text)
    : '{otp} is your EcoRider OTP. It is valid for {minutes} minutes. Do not share it with anyone.';

/*
 * Every endpoint of the API is on one of these lists: here, or in config/driver_auth.php.
 * REST_Controller::_remap() switches off an endpoint that is on none of them.
 * Everything is lower case, with the HTTP method.
 *
 * 'public' needs no login. All others need the token of a logged-in customer. user_id is always
 * the customer of the token; a request with another user_id is refused. The options are:
 *   set        values that the request cannot change
 *   user_path  the customer id is part of the address, and must be the customer of the token
 */
$config['customer_endpoints'] = [
    'authentication' => [
        // Login and signup. These check an OTP, a password or a signup token themselves.
        'login_post' => 'public',
        'otp_varify_post' => 'public',
        'check_mobile_post' => 'public',
        'verify_signup_otp_post' => 'public',
        'registration_post' => 'public',
        'forgot_password_send_otp_post' => 'public',
        'forgot_password_verify_otp_post' => 'public',
        'apiforgotpassword_post' => 'public',
        'logout_customer_post' => 'public',
        // Driver signup, before there is a driver account
        'api_driver_register_send_otp_post' => 'public',
        'api_driver_register_verify_otp_post' => 'public',
        'api_driversignup_post' => 'public',
        // The same for everybody: prices, cities and texts
        'trip_type_get' => 'public',
        'get_vehicle_post' => 'public',
        'get_charges_post' => 'public',
        'apigetvehiclelist_post' => 'public',
        'apivehicleduration_amount_post' => 'public',
        'apigetcity_post' => 'public',
        'get_settings_get' => 'public',
        'get_referral_amounts_get' => 'public',
        'apicustomersupport_post' => 'public',
        'apifaqs_post' => 'public',
        'apiprivacy_policy_post' => 'public',
        'apiterms_and_conditions_post' => 'public',
        'api_driver_privacy_policy_post' => 'public',
        'api_driver_terms_and_conditions_post' => 'public',

        'get_profile_post' => [],
        'update_userprofile_post' => [],
        'changepassword_post' => [],
        'delete_user_post' => [],
        'create_booking_order_post' => [],
        'apiaddbookingvehicle_post' => [],
        'apiusergetallbooking_post' => [],
        'apiusergetacceptbooking_post' => [],
        'gettransaction_post' => [],
        'apigetnotification_post' => [],
        'user_referral_history_post' => [],
        'view_map_post' => [], // names and positions of the drivers who are online
        // A driver uses these two with user_type=driver, see config/driver_auth.php
        'create_conversation_post' => ['set' => ['user_type' => 'user']],
        'getconversation_post' => ['set' => ['user_type' => 'user']],
    ],
    'payment' => [
        'cancel_ride_reason_post' => 'public',

        'cancel_booking_post' => [],
        'addreviews_post' => [],
        'get_promo_code_post' => [],
        'apply_promo_code_post' => [],
        'user_get_widrwwal_post' => [],
    ],
    'users' => [
        'getwallet_get' => ['user_path' => true],
    ],
    'sos' => [
        'getemergency_numbers_post' => 'public',

        'trigger_post' => ['set' => ['user_type' => 'passenger']],
        'trigger_passenger_post' => ['set' => ['user_type' => 'passenger']],
    ],
    'driver/page' => [
        'get_rules_regutlation_get' => 'public',
    ],
];
