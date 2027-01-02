<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * DEVELOPMENT SERVER ONLY: shows the OTP inside the test apps while there is no SMS gateway.
 *
 * Off unless a copy of this file named test_otp.php exists. Git ignores that copy and the deployment never
 * touches it. NEVER put it on a production server, and delete it when the tests are done.
 *
 * The code goes to the app only when all of this is true: the address is 'host', the date is not after
 * 'until' (at most 31 days ahead), and the app sends the secret test key. It then works for EVERY customer
 * and driver, so whoever has a test app can log in to any account on that server: keep the test apps private.
 * To stop all test apps at once, delete the file or change 'key_hash'.
 * The limits, the expiry and the check of the code stay the same.
 */
$config['test_otp'] = [
    'host' => 'example.com',          // the address of the development server, without https://
    'until' => '2000-01-01',          // last day, year-month-day
    'key_hash' => '',                 // SHA-256 of the test key; the key itself is only in the test apps
];
