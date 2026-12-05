<?php
/**
 * Bootstrap: nạp cấu hình, khởi tạo session và các module lõi.
 * Mọi trang đều bắt đầu bằng: require_once __DIR__ . '/app/bootstrap.php';
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);

// --- Cấu hình (mặc định + ghi đè local) ---
$GLOBALS['config'] = require ROOT_PATH . '/config/config.php';
$localConfig = ROOT_PATH . '/config/config.local.php';
if (is_file($localConfig)) {
    $GLOBALS['config'] = array_replace_recursive($GLOBALS['config'], require $localConfig);
}

date_default_timezone_set($GLOBALS['config']['app']['timezone']);
mb_internal_encoding('UTF-8');

if ($GLOBALS['config']['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/storage/logs/php-error.log');

// --- Session ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('TECHPHONESESSID');
    session_start();
}

require_once APP_PATH . '/helpers.php';
require_once APP_PATH . '/db.php';
require_once APP_PATH . '/auth.php';
require_once APP_PATH . '/models/products.php';
require_once APP_PATH . '/models/cart.php';
require_once APP_PATH . '/models/orders.php';
require_once APP_PATH . '/mailer.php';
