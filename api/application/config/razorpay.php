<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Razorpay settings. Never write a key in this file.
 * The keys are read from a private file outside the project, which returns:
 *     ['key_id' => 'rzp_test_...', 'key_secret' => '...']
 * Without that file every online payment check answers "not available".
 */
$config['razorpay'] = ['key_id' => '', 'key_secret' => '', 'api_url' => 'https://api.razorpay.com/v1'];

$private_file = getenv('ECORIDER_RAZORPAY_FILE') ?: 'C:/dev/ecorider_private/razorpay_local.php';
if (is_file($private_file)) {
    $config['razorpay'] = array_merge($config['razorpay'], (array) include $private_file);
}
