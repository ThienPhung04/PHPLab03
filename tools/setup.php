<?php
// Chỉ chạy CLI. Không mở endpoint web để khởi tạo hoặc thay đổi database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Ho_Chi_Minh');
$root = dirname(__DIR__);
foreach (['MiniShop', 'FoundIt'] as $app) {
    $dir = $root . '/' . $app;
    if (!is_file($dir . '/config.php')) copy($dir . '/config.example.php', $dir . '/config.php');
    $config = require $dir . '/config.php'; $db = $config['db'];
    if (!in_array($db['name'], ['phplab03_minishop', 'phplab03_foundit'], true)) exit("Tên DB chưa được cho phép bởi công cụ setup.\n");
    $server = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $server->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
    $stmt->execute([$db['name']]);
    if ((int) $stmt->fetchColumn() > 0) {
        echo "$app: database đã có bảng, không import/ghi đè dữ liệu.\n";
    } else {
        $server->exec(file_get_contents($dir . '/database/schema.sql'));
        echo "$app: đã tạo database mới.\n";
    }
    $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Chỉ thêm tài khoản mẫu còn thiếu, không đổi mật khẩu/quyền tài khoản đã có.
    foreach ([['admin', 'Admin@123', 'Quản trị viên', 'admin'], ['student', 'Student@123', 'Nguyễn Văn An', 'user'], ['student_b', 'StudentB@123', 'Trần Thị Bình', 'user']] as $account) {
        if ($app === 'MiniShop' && $account[0] === 'student_b') continue;
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?'); $stmt->execute([$account[0]]);
        if (!$stmt->fetchColumn()) {
            $stmt = $pdo->prepare('INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$account[0], $account[0] . '@' . strtolower($app) . '.local', $account[2], password_hash($account[1], PASSWORD_DEFAULT), $account[3]]);
        }
    }
    foreach (['avatars', $app === 'FoundIt' ? 'items' : 'products'] as $folder) {
        if (!is_dir($dir . '/uploads/' . $folder)) mkdir($dir . '/uploads/' . $folder, 0755, true);
    }
    if ($app === 'FoundIt' && (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn() === 0) {
        $owner = (int) $pdo->query("SELECT id FROM users WHERE username = 'student'")->fetchColumn();
        $other = (int) $pdo->query("SELECT id FROM users WHERE username = 'student_b'")->fetchColumn();
        $samples = [
            ['Tai nghe không dây màu trắng', 'electronics', 'Thư viện tầng 2'],
            ['Ví nâu nhặt tại nhà xe', 'wallet', 'Nhà xe khu B'],
            ['Thẻ sinh viên trước giảng đường', 'documents', 'Sảnh giảng đường A'],
            ['Balo xanh ở sân bóng', 'clothing', 'Sân bóng phía đông'],
            ['Chùm chìa khóa có móc đỏ', 'other', 'Căn tin khu C'],
            ['Máy tính cầm tay màu đen', 'electronics', 'Phòng học B204'],
            ['Túi đựng giấy tờ màu be', 'documents', 'Hành lang khu D'],
            ['Áo khoác đen trong phòng tự học', 'clothing', 'Phòng tự học A3'],
            ['Ví nhỏ màu xanh nhạt', 'wallet', 'Ghế đá khu vườn'],
            ['Bình nước giữ nhiệt', 'other', 'Sân thể thao'],
            ['Hộp tai nghe màu đen', 'electronics', 'Thư viện tầng 1'],
            ['Thẻ thư viện có bao nhựa', 'documents', 'Khu dịch vụ sinh viên'],
        ];
        foreach ($samples as $i => $sample) {
            $filename = bin2hex(random_bytes(16)) . '.png';
            if (!copy($root . '/sample-images/' . $sample[1] . '.png', $dir . '/uploads/items/' . $filename)) exit("Thiếu ảnh mẫu.\n");
            $date = (new DateTimeImmutable('today'))->modify('-' . ($i % 6) . ' days')->format('Y-m-d');
            $stmt = $pdo->prepare('INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$i % 2 ? $other : $owner, $sample[0], 'Dữ liệu minh họa cho bài thực hành. Đồ được nhặt tại khu vực ghi trên tin. Người nhận cần mô tả đặc điểm riêng để xác minh.', $sample[1], $sample[2], $date, $i >= 10 ? 'returned' : 'open', $filename]);
        }
        echo "FoundIt: đã thêm 12 tin minh họa, trong đó 10 tin đang tìm chủ.\n";
    }
}
echo "Hoàn tất. Mở http://localhost/PHPLab03/\n";
