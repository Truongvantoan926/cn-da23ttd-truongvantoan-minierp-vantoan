<?php

declare(strict_types=1);

$forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
$forwardedProto = is_string($forwardedProto)
    ? strtolower(trim(explode(',', $forwardedProto)[0]))
    : '';
$httpsEnabled = (
    !empty($_SERVER['HTTPS'])
    && strtolower((string) $_SERVER['HTTPS']) !== 'off'
) || $forwardedProto === 'https'
    || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$host = is_string($host) ? trim($host) : 'localhost';
if (preg_match('/\A(?:[a-z0-9.-]+|\[[a-f0-9:.]+\])(?::[0-9]{1,5})?\z/i', $host) !== 1) {
    $host = 'localhost';
}

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$scriptName = is_string($scriptName) ? str_replace('\\', '/', $scriptName) : '';
$basePath = str_replace('\\', '/', dirname($scriptName));
$basePath = rtrim($basePath, '/.');
if (preg_match('~/src/public$~i', $basePath) === 1) {
    $basePath = substr($basePath, 0, -strlen('/src/public'));
}

$requestHost = parse_url('http://' . $host, PHP_URL_HOST);
$requestHost = is_string($requestHost) ? strtolower(trim($requestHost, '[]')) : '';
$isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
if (!defined('APP_ENV')) {
    define('APP_ENV', $isLocalHost ? 'development' : 'production');
}
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}

if (!defined('APP_HTTPS')) {
    define('APP_HTTPS', $httpsEnabled);
}
if (!defined('BREVO_API_KEY')) {
    $brevoApiKey = getenv('BREVO_API_KEY');
    define(
        'BREVO_API_KEY',
        is_string($brevoApiKey) && trim($brevoApiKey) !== ''
            ? trim($brevoApiKey)
            : ''
    );
}
if (!defined('MAIL_FROM_EMAIL')) {
    $mailFromEmail = getenv('MAIL_FROM_EMAIL');
    define(
        'MAIL_FROM_EMAIL',
        is_string($mailFromEmail) && trim($mailFromEmail) !== ''
            ? trim($mailFromEmail)
            : 'toantruong926@gmail.com'
    );
}
if (!defined('MAIL_FROM_NAME')) {
    $mailFromName = getenv('MAIL_FROM_NAME');
    define(
        'MAIL_FROM_NAME',
        is_string($mailFromName) && trim($mailFromName) !== ''
            ? trim($mailFromName)
            : 'Công ty TNHH Văn Toàn'
    );
}
if (!defined('BASE_URL')) {
    define(
        'BASE_URL',
        ($httpsEnabled ? 'https://' : 'http://') . $host . $basePath
    );
}
if (!defined('VNPAY_TMN_CODE')) {
    define('VNPAY_TMN_CODE', 'F6D44YE2');
}
if (!defined('VNPAY_HASH_SECRET')) {
    $vnpayHashSecret = getenv('VNPAY_HASH_SECRET');
    define(
        'VNPAY_HASH_SECRET',
        is_string($vnpayHashSecret) && trim($vnpayHashSecret) !== ''
            ? trim($vnpayHashSecret)
            : ''
    );
}
if (!defined('VNPAY_URL')) {
    define('VNPAY_URL', 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html');
}
if (!defined('VNPAY_RETURN_URL')) {
    define('VNPAY_RETURN_URL', BASE_URL . '/shop/vnpayReturn');
}
if (!defined('VNPAY_IPN_URL')) {
    define('VNPAY_IPN_URL', BASE_URL . '/shop/vnpayIpn');
}