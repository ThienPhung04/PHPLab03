<?php
require __DIR__ . '/lib/bootstrap.php';
 
if (!is_post()) {                            // đăng xuất qua nút POST, không qua link GET
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();
 
logout_user();
session_start();                             // mở phiên MỚI chỉ để mang flash message
session_regenerate_id(true);                 // cấp mã session mới (mã cũ đã bị huỷ)
flash('success', 'Bạn đã đăng xuất.');
redirect_to('login.php');
