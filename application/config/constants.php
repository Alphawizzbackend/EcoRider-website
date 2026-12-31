<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| File and Directory Modes
|--------------------------------------------------------------------------
|
| These prefs are used when checking and setting modes when working
| with the file system.  The defaults are fine on servers with proper
| security, but you may wish (or even need) to change the values in
| certain environments (Apache running a separate process for each
| user, PHP under CGI with Apache suEXEC, etc.).  Octal values should
| always be used to set the mode correctly.
|
*/
define('ANDROID_PUSH_SERVER_URL', 'https://fcm.googleapis.com/fcm/send');
define('ANDROID_USER_PUSH_ACCESS_KEY', 'AAAAF1xUguE:APA91bFcRxUGLh-RYu4hTmVv3rTwf-JYj3ncGtmFukh8aCW0zvVCAH6_n00FO_m-KQwhMA_UZbIh_31TNIpDyqnSj6cXznjnZ5t7vV8rS3QtoXVkD6AhSK2W0g4Wi92C1uP21qPjzBGADfCvNUojk2IIxa-2VQEr3g');
define('ANDROID_DRIVER_PUSH_ACCESS_KEY', 'AAAAEcAy50o:APA91bG_jfexwQRsDv1ZUaFlzZ1JS8FBeby2SRP7ywRXFK9KV0TdEbVzSNRS1XkV7z8PR5jQ8tf6ald9F9yHYdO_-O-60dqRDItmrW2BJDAgM7jqhYK-3c-DB39KUyFS5F26RO-jKtqk3FV4TkCoTXaOzQ2HmXIJfw');

define("APP_SECRET_KEY", "app_secret_key");

define('FILE_READ_MODE', 0644);
define('FILE_WRITE_MODE', 0666);
define('DIR_READ_MODE', 0755);
define('DIR_WRITE_MODE', 0777);

/*
|--------------------------------------------------------------------------
| File Stream Modes
|--------------------------------------------------------------------------
|
| These modes are used when working with fopen()/popen()
|
*/

define('FOPEN_READ',							'rb');
define('FOPEN_READ_WRITE',						'r+b');
define('FOPEN_WRITE_CREATE_DESTRUCTIVE',		'wb'); // truncates existing file data, use with care
define('FOPEN_READ_WRITE_CREATE_DESTRUCTIVE',	'w+b'); // truncates existing file data, use with care
define('FOPEN_WRITE_CREATE',					'ab');
define('FOPEN_READ_WRITE_CREATE',				'a+b');
define('FOPEN_WRITE_CREATE_STRICT',				'xb');
define('FOPEN_READ_WRITE_CREATE_STRICT',		'x+b');


/* End of file constants.php */
/* Location: ./application/config/constants.php */