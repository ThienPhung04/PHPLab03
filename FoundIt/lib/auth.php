<?php
declare(strict_types=1);
function current_user(PDO $pdo): ?array {
    static $cached = false;
    if ($cached !== false) return $cached;
    if (empty($_SESSION['user_id'])) return $cached = null;
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) { unset($_SESSION['user_id'], $_SESSION['role']); return $cached = null; }
    $_SESSION['role'] = $user['role'];
    return $cached = $user;
}
function require_login(PDO $pdo): array {
    $user = current_user($pdo);
    if (!$user) { flash('error', 'Vui lòng đăng nhập để tiếp tục.'); redirect_to('login.php'); }
    return $user;
}
function is_admin(?array $user): bool { return $user !== null && $user['role'] === 'admin'; }
function require_role(PDO $pdo, string $role): array {
    $user = require_login($pdo);
    if ($user['role'] !== $role) fail(403, 'Tài khoản của bạn không có quyền quản trị.');
    return $user;
}
function can_manage_item(?array $user, array $item): bool {
    return $user !== null && (is_admin($user) || (int) $user['id'] === (int) $item['user_id']);
}
function require_manage_item(PDO $pdo, array $user, mixed $id): array {
    $item = item_by_id($pdo, $id);
    if (!can_manage_item($user, $item)) fail(403, 'Chỉ người đăng tin hoặc quản trị viên được quản lý tin này.');
    return $item;
}
function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    unset($_SESSION['csrf_token']);
}
function logout_user(): void {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
        'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?? 'Lax']);
    session_destroy();
}
