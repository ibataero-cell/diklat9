<?php

$config = $config ?? require __DIR__ . '/config.php';
$db = $config['db'];

try {
    $conn = mysqli_connect($db['host'], $db['user'], $db['pass'], $db['name']);
} catch (Throwable $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Terjadi kesalahan sistem. Silakan coba lagi nanti.');
}

if (!$conn) {
    error_log('DB connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Terjadi kesalahan sistem. Silakan coba lagi nanti.');
}

mysqli_set_charset($conn, 'utf8mb4');
