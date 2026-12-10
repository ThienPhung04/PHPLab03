<?php
// Thông số của ứng dụng. Sửa phần 'db' cho đúng máy của bạn.
// File này chứa mật khẩu: thêm config.php vào .gitignore, đừng đẩy lên GitHub.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'phplab03_minishop',
        'user' => 'root',
        'pass' => '',          // XAMPP mặc định: root, mật khẩu rỗng
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page'         => 6,                 // số sản phẩm mỗi trang
];
