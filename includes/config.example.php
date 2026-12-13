<?php
return [
    'db' => [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'name' => 'db_passmeksa_fix',
    ],
    'fonnte_api_key' => 'ISI_API_KEY_FONNTE_DI_SINI',
    'app' => [
        'timezone' => 'Asia/Jakarta',
        'session_timeout' => 1800,
        'debug' => false,
        'force_https' => false,
        'hsts' => false,
        'upload_dir' => __DIR__ . '/../assets/uploads',
        'upload_url' => 'assets/uploads/',
        'max_upload_size' => 2 * 1024 * 1024,
    ],
];
