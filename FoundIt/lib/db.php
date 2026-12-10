<?php
declare(strict_types=1);
$db = $config['db'];
$dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $error) {
    error_log('FoundIt DB connection: ' . $error->getMessage());
    http_response_code(500);
    exit('Không kết nối được cơ sở dữ liệu. Vui lòng kiểm tra cấu hình hoặc thử lại sau.');
}
