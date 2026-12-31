<?php defined('BASEPATH') OR exit('No direct script access allowed');

$config = array
(
    'protocol' => 'sendmail', // 'mail', 'sendmail', or 'smtp'
    'smtp_host' => (string) getenv('MAIL_SMTP_HOST'), 
    'smtp_port' => 465,
    'smtp_user' => (string) getenv('MAIL_SMTP_USER'),
    'smtp_pass' => (string) getenv('MAIL_SMTP_PASS'),
    'smtp_crypto' => 'ssl', //can be 'ssl' or 'tls' for example
    'mailtype' => 'text', //plaintext 'text' mails or 'html'
    'smtp_timeout' => '4', //in seconds
    'charset' => 'iso-8859-1',
    'wordwrap' => TRUE
);





