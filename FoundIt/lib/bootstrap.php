<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('FOUNDITSESSID');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
require_once __DIR__ . '/functions.php';
if (!is_file(__DIR__ . '/../config.php')) {
    http_response_code(500);
    exit('Chưa có config.php. Hãy sao chép config.example.php và chạy hướng dẫn cài đặt.');
}
$config = require __DIR__ . '/../config.php';
require __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
