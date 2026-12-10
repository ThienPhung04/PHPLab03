<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET', 'POST']);
if (current_user($pdo)) redirect_to('index.php');
$username = ''; $error = '';
if (is_post()) {
    verify_csrf(); $username = trim(input_text($_POST, 'username')); $password = input_text($_POST, 'password');
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
    $stmt->execute([$username]); $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) { login_user($user); flash('success', 'Đăng nhập thành công.'); redirect_to('index.php'); }
    $error = 'Sai username hoặc mật khẩu.'; http_response_code(422);
}
$pageTitle = 'Đăng nhập'; require __DIR__ . '/partials/header.php';
?>
<section class="auth-box"><div class="page-title"><h1>Chào mừng trở lại</h1><p class="intro">Đăng nhập để đăng tin, quản lý tin của bạn và xem email liên hệ.</p></div><?php if ($error): ?><p class="error-summary" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="panel form-stack" novalidate><?= csrf_field() ?><label for="username">Username<input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required></label><label for="password">Mật khẩu<input id="password" name="password" type="password" autocomplete="current-password" required></label><button class="btn">Đăng nhập</button></form><p>Chưa có tài khoản? <a href="register.php">Tạo tài khoản</a></p></section>
<?php require __DIR__ . '/partials/footer.php'; ?>
