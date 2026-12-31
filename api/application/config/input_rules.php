<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * What an endpoint accepts, see libraries/Input_rules.php. Everything is lower case, with the HTTP method.
 * An endpoint that is not listed still gets the checks for every request: single texts of a sensible length, real pictures.
 *
 *   fields     field => 'type|option|option=value'
 *                required   must be there
 *                label      its name in the message
 *                column     the stored column (only with 'stored')
 *                clear      an empty value empties the stored one; otherwise the stored one stays
 *                default    used when it is empty
 *                min_age    the youngest age for a birth date
 *                western    only letters that the database column can compare
 *   stored     [table, field with the id]: a profile. Only new or changed values are checked
 *   positions  pairs of latitude and longitude that belong together
 *   emergency  the emergency numbers and the field with the own number
 *   files      pictures that must be sent, with their name in the message
 *   webp       WebP pictures are allowed too
 *   unless_paid  not for a booking that was paid online: it was checked before the payment and must be saved now
 *   harmless   never refuse: a value that cannot be used is left out (SOS)
 */

$gender = 'male,female,other,others';

$trip = [
    'pickup_address' => 'text|required|min=2|max=500|label=pickup address',
    'drop_address' => 'text|required|min=2|max=500|label=drop address',
    'latitude' => 'latitude',
    'longitude' => 'longitude',
    'drop_lat' => 'latitude',
    'drop_long' => 'longitude',
    'city_id' => 'id|label=city',
    'city_name' => 'text|required|max=200|label=pickup city',
    'trip_id' => 'id|required|label=trip type',
    'vehicle_id' => 'id|required|label=vehicle',
    'manual_type' => 'choice|of=auto,manual|label=gear type',
    'pickup_date' => 'date|required|label=start date',
    'pickup_time' => 'time|required|label=start time',
    'drop_date' => 'date|required|label=end date',
    'drop_time' => 'time|required|label=end time',
    'distance_km' => 'decimal|max=10000|label=distance',
    'total_amount' => 'decimal|required|max=99999999|label=amount',
    'promo_code' => 'text|max=50|western|label=promo code',
    'trip_type_name' => 'text|max=100|label=trip type',
    'duration' => 'text|max=100',
];
$trip_positions = [['latitude', 'longitude'], ['drop_lat', 'drop_long']];

$chat = ['message' => 'text|required|max=250|label=message', 'booking_id' => 'id|required|label=ride'];

// Bank data and the rest of a driver's papers; the same fields are used for the signup and the profile
$driver_papers = function ($required) {
    $r = $required ? '|required' : '';
    return [
        'gender' => "choice|of=male,female,other,others|column=gender|label=gender$r",
        'dob' => "birth_date|min_age=18|column=dob|label=date of birth$r",
        'driving_exp' => "int|min=0|max=60|column=driving_exp|label=driving experience$r",
        'license_no' => "licence|column=license_no|label=licence number$r",
        'driving_expire' => "expiry_date|column=driving_expire|label=licence expiry date$r",
        'driver_console_alcohal' => "choice|of=yes,no|column=driver_console_alcohal|label=answer about alcohol$r",
        'current_address' => "address|column=address|label=address$r",
        'region' => "place|digits|column=region|label=region$r",
        'state' => "place|column=state|label=state$r",
        'city' => "place|column=city|label=city$r",
        'pin_code' => "pin_code|column=pin_code|label=PIN code$r",
        'bank_name' => "place|digits|column=bank_name|label=bank name$r",
        'account_number' => "account_number|column=account_number|label=account number$r",
        'ifsc_code' => "ifsc|column=ifsc_code|label=IFSC code$r",
        'upi_id' => 'upi|column=upi_id|label=UPI ID',
        'emergency_contact1' => 'mobile|clear|column=emergency_contact1|label=first emergency number',
        'emergency_contact2' => 'mobile|clear|column=emergency_contact2|label=second emergency number',
        'emergency_contact1_email' => 'email|clear|column=emergency_contact1_email|label=first emergency email address',
        'emergency_contact2_email' => 'email|clear|column=emergency_contact2_email|label=second emergency email address',
    ];
};
$driver_emergency = ['numbers' => ['emergency_contact1', 'emergency_contact2'], 'own' => 'user_phone'];

$config['input_rules'] = [
    // ---------------------------------------------------------------- customer app
    'authentication/registration_post' => ['fields' => [
        'user_fullname' => 'name|required|label=name',
        'user_email' => 'email|required|max=50|label=email address',
        'gender' => "choice|required|of=$gender|label=gender",
        'dob' => 'birth_date|required|label=date of birth',
        'city_id' => 'city|required|label=city',
        'address' => 'address|label=address',
        'rc_number' => 'licence|label=licence number',
        'friends_code' => 'code|max=11|label=referral code',
        'firebaseToken' => 'text|max=250|label=device',
    ]],
    'authentication/update_userprofile_post' => ['stored' => ['userdetails', 'user_id'], 'fields' => [
        'user_fullname' => 'name|required|column=username|label=name',
        'user_email' => 'email|max=50|column=email|label=email address',
        'gender' => "choice|of=$gender|column=gender|label=gender",
        'dob' => 'birth_date|column=dob|label=date of birth',
        'city_id' => 'city|column=city_id|label=city',
        'rc_number' => 'licence|column=license_number|label=licence number',
    ]],
    'authentication/get_charges_post' => ['fields' => [
        'from_date' => 'date|label=start date',
        'from_time' => 'time|label=start time',
        'to_date' => 'date|label=end date',
        'to_time' => 'time|label=end time',
        'car_model_id' => 'id|label=vehicle',
        'city_name' => 'text|max=200|label=city',
        'distance_km' => 'decimal|max=10000|label=distance',
    ]],
    'authentication/create_booking_order_post' => ['fields' => $trip, 'positions' => $trip_positions],
    'authentication/apiaddbookingvehicle_post' => ['fields' => $trip, 'positions' => $trip_positions, 'unless_paid' => true],
    'authentication/create_conversation_post' => ['fields' => $chat],
    'payment/cancel_booking_post' => ['fields' => ['booking_id' => 'code|max=30|label=booking']],
    'payment/addreviews_post' => ['fields' => ['comments' => 'text|max=500|label=review']],
    'payment/apply_promo_code_post' => ['fields' => ['promo_code' => 'text|max=50|western|label=promo code']],

    // ---------------------------------------------------------------- driver app
    'authentication/api_driversignup_post' => [
        'fields' => [
            'user_fullname' => 'name|required|label=name',
            'friends_code' => 'code|max=11|label=referral code',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
        ] + $driver_papers(true),
        'emergency' => $driver_emergency,
        'files' => [
            'user_image' => 'profile picture',
            'aadhar_card_f' => 'front of the Aadhaar card',
            'aadhar_card_b' => 'back of the Aadhaar card',
            'driving_licence_photo' => 'picture of the driving licence',
            'police_verification_document' => 'police verification document',
        ],
    ],
    'authentication/api_driverupdateprofile_post' => [
        'stored' => ['driver_details', 'driver_id'],
        'fields' => [
            'user_fullname' => 'name|required|column=user_name|label=name',
            'user_phone' => 'mobile|column=phone|label=mobile number',
            'user_email' => 'email|column=email|label=email address',
        ] + $driver_papers(false),
        'emergency' => $driver_emergency,
    ],
    'driver/authentication/update_driver_profile_post' => [
        'stored' => ['driver_details', 'user_id'],
        'fields' => [
            'user_fullname' => 'name|required|column=user_name|label=name',
            'user_phone' => 'mobile|column=phone|label=mobile number',
            'user_email' => 'email|column=email|label=email address',
            'dob' => 'birth_date|min_age=18|column=dob|label=date of birth',
            'gender' => "choice|of=$gender|column=gender|label=gender",
            'car_no' => 'text|max=20|column=car_no|label=vehicle number',
            'car_type' => 'text|max=50|column=car_type|label=vehicle type',
            'car_model' => 'text|max=100|column=car_model|label=vehicle model',
            'bank_name' => 'place|digits|column=bank_name|label=bank name',
            'account_number' => 'account_number|column=account_number|label=account number',
            'ifsc_code' => 'ifsc|column=ifsc_code|label=IFSC code',
            'emergency_mobile' => 'mobile|column=emergency_contact1|label=emergency number',
            'emergency_gmail' => 'email|column=emergency_contact1_email|label=emergency email address',
        ],
        'emergency' => ['numbers' => ['emergency_mobile'], 'own' => 'user_phone'],
    ],
    'driver/authentication/update_bank_details_post' => [
        'stored' => ['driver_details', 'user_id'],
        'fields' => [
            'bank_name' => 'place|digits|column=bank_name|label=bank name',
            'account_number' => 'account_number|column=account_number|label=account number',
            'bank_code' => 'ifsc|column=ifsc_code|label=IFSC code',
        ],
    ],
    // Also used to check the stored bank account before a withdrawal
    'driver/authentication/driver_bank_post' => ['fields' => [
        'bank_name' => 'place|digits|required|label=bank name',
        'account_number' => 'account_number|required|label=account number',
        'bank_code' => 'ifsc|required|label=IFSC code',
    ]],
    'driver/authentication/update_lat_lang_driver_post' => [
        'fields' => ['lat' => 'latitude', 'lang' => 'longitude'], 'positions' => [['lat', 'lang']],
    ],
    'payment/driver_last_lat_lang_post' => [
        'fields' => ['lat' => 'latitude|required|label=latitude', 'lang' => 'longitude|required|label=longitude'], 'positions' => [['lat', 'lang']],
    ],
    'driver/authentication/update_driver_online_post' => ['fields' => ['online_ofline' => 'choice|of=1,2|label=status']],
    'driver/payment/accept_reject_driver_post' => ['fields' => ['accept_reject' => 'choice|of=1,2,3|label=status']],
    'driver/payment/start_ride_post' => ['webp' => true, 'fields' => []],
    'driver/payment/complete_ride_driver_post' => ['webp' => true, 'fields' => []],
    'authentication/ride_history_post' => ['fields' => [
        'limit' => 'list_number|min=1|max=500|default=10', 'offset' => 'list_number|min=0|max=100000000|default=0',
    ]],
    'authentication/download_report_post' => ['fields' => [
        'start_date' => 'date|label=start date', 'end_date' => 'date|label=end date',
    ]],
    'driver/walletv2/history_get' => ['fields' => [
        'limit' => 'list_number|min=1|max=500|default=20', 'offset' => 'list_number|min=0|max=100000000|default=0',
    ]],

    // ---------------------------------------------------------------- an SOS must always go through
    'sos/trigger_post' => ['harmless' => true, 'fields' => []],
    'sos/trigger_driver_post' => ['harmless' => true, 'fields' => []],
    'sos/trigger_passenger_post' => ['harmless' => true, 'fields' => []],
];
