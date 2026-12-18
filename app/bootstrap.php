<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/validation.php';
require_once __DIR__ . '/helpers/http.php';
require_once __DIR__ . '/models/users.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/models/menu.php';
require_once __DIR__ . '/models/orders.php';
require_once __DIR__ . '/services/cart.php';
require_once __DIR__ . '/services/images.php';
require_once __DIR__ . '/../resources/views/layout.php';
require_once __DIR__ . '/../resources/views/components.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');
set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Request error</title>'
        . '<p>ThirdBrew could not complete this request. Please try again later.</p></html>';
});

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('THIRDBREW');
$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || (isset($_SERVER['HTTP_CF_VISITOR']) && str_contains((string) $_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"'));
session_set_cookie_params([
    'path' => rtrim(config('base_path'), '/') . '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (!session_start()) {
    throw new RuntimeException('PHP could not start a session. Check the session directory permissions.');
}
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

