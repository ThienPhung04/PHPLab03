<?php
declare(strict_types=1);
// Mọi trang require file này ở DÒNG ĐẦU, trước khi in bất kỳ HTML nào.
 
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
 
$config = require __DIR__ . '/../config.php';
 
require_once __DIR__ . '/functions.php';
require __DIR__ . '/db.php';            // tạo $pdo
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
