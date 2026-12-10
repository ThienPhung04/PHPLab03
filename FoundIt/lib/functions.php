<?php
declare(strict_types=1);
const CATEGORIES = [
    'electronics' => 'Đồ điện tử', 'documents' => 'Giấy tờ / thẻ',
    'wallet' => 'Ví / tiền', 'clothing' => 'Quần áo / balo', 'other' => 'Khác',
];
const STATUSES = ['open' => 'Đang tìm chủ', 'returned' => 'Đã trả lại'];

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function input_text(array $input, string $key, string $fallback = ''): string {
    return is_string($input[$key] ?? null) ? $input[$key] : $fallback;
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function redirect_to(string $path): never { header('Location: ' . $path, true, 303); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function take_flashes(): array { $messages = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $messages; }
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $sent = $_POST['csrf_token'] ?? null;
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) fail(403, 'Token không hợp lệ. Tải lại trang rồi thử lại.');
}
function fail(int $code, string $message): never {
    global $pdo;
    http_response_code($code);
    $pageTitle = match ($code) {403 => 'Không có quyền truy cập', 404 => 'Không tìm thấy tin', 405 => 'Phương thức không được hỗ trợ', default => 'Không thể xử lý yêu cầu'};
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel empty"><span class="tag">HTTP ' . $code . '</span><h2>' . e($pageTitle) . '</h2><p>' . e($message) . '</p><a class="btn" href="index.php">Về danh sách</a></section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}
function allow_methods(array $methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        fail(405, 'Thao tác này không hỗ trợ phương thức vừa sử dụng.');
    }
}
function positive_id(mixed $raw): int|false {
    return is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
}
function validate_item(array $input): array {
    $errors = [];
    $data = [];
    foreach (['title', 'description', 'category', 'location', 'found_date'] as $key) $data[$key] = trim(input_text($input, $key));
    foreach (['title' => [3, 120, 'Tiêu đề'], 'description' => [10, 1000, 'Mô tả'], 'location' => [2, 100, 'Nơi nhặt']] as $key => $rule) {
        $length = mb_strlen($data[$key], 'UTF-8');
        if ($length < $rule[0] || $length > $rule[1]) $errors[$key] = "{$rule[2]} phải có từ {$rule[0]} đến {$rule[1]} ký tự.";
    }
    if (!isset(CATEGORIES[$data['category']])) $errors['category'] = 'Vui lòng chọn danh mục hợp lệ.';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data['found_date'])
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $data['found_date']) : false;
    if (!$date || $date->format('Y-m-d') !== $data['found_date']) {
        $errors['found_date'] = 'Ngày nhặt phải đúng định dạng năm tháng ngày và là ngày có thật.';
    } elseif ($date > new DateTimeImmutable('today')) {
        $errors['found_date'] = 'Ngày nhặt không được ở tương lai.';
    }
    return ['errors' => $errors, 'data' => $data];
}
function item_by_id(PDO $pdo, mixed $raw): array {
    $id = positive_id($raw);
    $item = false;
    if ($id !== false) {
        $stmt = $pdo->prepare('SELECT i.*, u.full_name AS owner_name, u.email AS owner_email FROM items i JOIN users u ON u.id = i.user_id WHERE i.id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
    }
    if (!$item) fail(404, 'Mã tin không hợp lệ hoặc tin đã được xóa.');
    return $item;
}
