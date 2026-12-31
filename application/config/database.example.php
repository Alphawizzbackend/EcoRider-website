
<?php defined("BASEPATH") OR exit("No direct script access allowed");$active_group = "default";
       $query_builder = TRUE;
$db["default"] = array("dsn"  => "",
"hostname" => "localhost", 
'username' => 'root',
'password' => '',
'database' => 'ecorider', 
"dbdriver" => "mysqli",
"pconnect" => FALSE,
"db_debug" => (ENVIRONMENT !== "production"),
"cache_on" => FALSE,
"cachedir" => "",
// "char_set" => "utf8",
// "dbcollat" => "utf8_general_ci",
"char_set" => "utf8mb4",
"dbcollat" => "utf8mb4_unicode_ci",
"swap_pre" => "",
"encrypt" => FALSE,
"compress" => FALSE,
"stricton" => FALSE,
"failover" => array(),
"save_queries" => TRUE);

// A server can keep its own values in environment settings, so that uploading this file does not replace them
foreach (array('hostname' => 'ECORIDER_DB_HOST', 'username' => 'ECORIDER_DB_USER', 'password' => 'ECORIDER_DB_PASS', 'database' => 'ECORIDER_DB_NAME') as $db_field => $db_setting) {
	if (getenv($db_setting) !== false && getenv($db_setting) !== '') {
		$db['default'][$db_field] = getenv($db_setting);
	}
}
unset($db_field, $db_setting);
