<?php
declare(strict_types=1);
 
/** Escape mọi thứ trước khi in ra HTML (chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
 
/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}
 
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}
 
/* ---------- CSRF ---------- */
 
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
 
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
 
/** Gọi ở đầu mọi nhánh POST. Sai token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}
 
/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */
 
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
 
function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}
 
function format_vnd(int|string $amount): string
{
    return number_format((int)$amount, 0, ',', '.') . ' ₫';
}
 
/* ---------- Validation sản phẩm (dùng chung cho create & edit) ---------- */
 
function validate_product(array $input): array
{
    $errors = [];
    $name  = trim((string)($input['name'] ?? ''));
    $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1000, 'max_range' => 1000000000]]);
    $qty   = filter_var($input['qty'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 100000]]);
 
    if ($name === '') {
        $errors['name'] = 'Tên sản phẩm là bắt buộc.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors['name'] = 'Tên phải từ 2 đến 120 ký tự.';
    }
    if ($price === false) {
        $errors['price'] = 'Giá phải là số nguyên từ 1.000 đến 1.000.000.000.';
    }
    if ($qty === false) {
        $errors['qty'] = 'Số lượng phải là số nguyên từ 0 đến 100.000.';
    }
 
    return [
        'errors' => $errors,
        'data'   => [
            'name'  => $name,
            'price' => $price === false ? (string)($input['price'] ?? '') : $price,
            'qty'   => $qty === false ? (string)($input['qty'] ?? '') : $qty,
        ],
    ];
}
