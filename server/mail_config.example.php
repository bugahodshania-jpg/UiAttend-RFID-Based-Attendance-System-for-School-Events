<?php
// Copy this file to mail_config.php and fill in the Gmail app password.
// Do not commit mail_config.php.

$MAIL_CONFIG = [
    'host'       => 'smtp.gmail.com',
    'smtp_auth'  => true,
    'smtp_secure'=> 'tls',
    'port'       => 587,
    'username'   => 'bugahodshania@gmail.com',
    'password'   => '',
    'from_email' => 'bugahodshania@gmail.com',
    'from_name'  => 'UiAttend',
];

$MAIL_CONFIG_FIRST_LOGIN = [
    'host'       => 'smtp.gmail.com',
    'smtp_auth'  => true,
    'smtp_secure'=> 'tls',
    'port'       => 587,
    'username'   => 'bugahodshania@gmail.com',
    'password'   => 'oigg jodx sgvf rgya',
    'from_email' => 'bugahodshania@gmail.com',
    'from_name'  => 'UiAttend',
];

$GLOBALS['MAIL_CONFIG'] = $MAIL_CONFIG;
$GLOBALS['MAIL_CONFIG_FIRST_LOGIN'] = $MAIL_CONFIG_FIRST_LOGIN;

if (!defined('UIATTEND_PUBLIC_URL')) {
    define('UIATTEND_PUBLIC_URL', '');
}
$GLOBALS['UIATTEND_PUBLIC_URL'] = UIATTEND_PUBLIC_URL;
