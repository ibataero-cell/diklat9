<?php

$config = require __DIR__ . '/config.php';

$debug = (bool) ($config['app']['debug'] ?? false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Jakarta');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

if (!$isHttps && !empty($config['app']['force_https']) && PHP_SAPI !== 'cli') {
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if ($host === '') {
        $host = 'localhost';
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: https://' . $host . $uri, true, 301);
    exit;
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if ($isHttps && !empty($config['app']['hsts'])) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) ($config['app']['session_timeout'] ?? 1800));

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('PASSMEKSASESS');
    session_start();
}

require_once __DIR__ . '/functions.php';

$sessionTimeout = (int) ($config['app']['session_timeout'] ?? 1800);
if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $sessionTimeout) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
    ];

    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'index.php') {
        redirect('index.php');
    }
}

// Polling statistik bukan aktivitas pengguna. Jangan perpanjang sesi
// hanya karena dashboard terbuka, supaya idle timeout tetap berlaku.
$isRealtimePoll = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin_stats.php';
if (!$isRealtimePoll) {
    $_SESSION['last_activity'] = time();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/election.php';
require_once __DIR__ . '/vote_log.php';

election_sync_schedule();
