<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET', 'POST']);
if (current_user($pdo)) redirect_to('index.php');
$data = ['username' => '', 'email' => '', 'full_name' => '']; $errors = [];
if (is_post()) {
    verify_csrf();
    foreach (array_keys($data) as $key) $data[$key] = trim(input_text($_POST, $key));
    $password = input_text($_POST, 'password'); $confirm = input_text($_POST, 'password_confirm');
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $data['username'])) $errors['username'] = 'Username từ 3 đến 30 ký tự: chữ không dấu, số hoặc dấu gạch dưới.';
    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || strlen($data['email']) > 120) $errors['email'] = 'Vui lòng nhập email hợp lệ, không quá 120 ký tự.';
    if (mb_strlen($data['full_name'], 'UTF-8') < 2 || mb_strlen($data['full_name'], 'UTF-8') > 100) $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
    if (mb_strlen($password, 'UTF-8') < 8) $errors['password'] = 'Mật khẩu cần ít nhất 8 ký tự.';
    if ($password !== $confirm) $errors['password_confirm'] = 'Xác nhận mật khẩu không khớp.';
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$data['username'], $data['email']]);
        foreach ($stmt->fetchAll() as $existing) {
            if (strcasecmp($existing['username'], $data['username']) === 0) $errors['username'] = 'Username đã được sử dụng.';
            if (strcasecmp($existing['email'], $data['email']) === 0) $errors['email'] = 'Email đã được sử dụng.';
        }
    }
    if (!$errors) {
        try {
            // Không nhận role từ form, kể cả khi client tự thêm hidden field.
            $stmt = $pdo->prepare('INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$data['username'], $data['email'], $data['full_name'], password_hash($password, PASSWORD_DEFAULT), 'user']);
            flash('success', 'Đã tạo tài khoản. Bạn có thể đăng nhập.'); redirect_to('login.php');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') $errors['username'] = 'Username hoặc email vừa được sử dụng. Vui lòng chọn giá trị khác.';
            else { error_log($error->getMessage()); $errors['form'] = 'Không tạo được tài khoản. Vui lòng thử lại.'; }
        }
    }
    http_response_code(422);
}
$pageTitle = 'Tạo tài khoản'; require __DIR__ . '/partials/header.php';
?>
<section class="auth-box"><div class="page-title"><h1>Tạo tài khoản</h1><p class="intro">Đăng tin nhặt được đồ và liên hệ người đăng để nhận lại đồ.</p></div>
<?php if ($errors): ?><p class="error-summary" role="alert"><?= e($errors['form'] ?? 'Vui lòng kiểm tra các trường bên dưới.') ?></p><?php endif; ?>
<form method="post" class="panel form-stack" novalidate><?= csrf_field() ?>
<?php foreach (['username' => ['Username', 'text', 'username'], 'email' => ['Email', 'email', 'email'], 'full_name' => ['Họ tên', 'text', 'name']] as $key => $field): ?><label for="<?= e($key) ?>"><?= e($field[0]) ?><input id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($field[1]) ?>" autocomplete="<?= e($field[2]) ?>" required value="<?= e($data[$key]) ?>" aria-describedby="<?= e($key) ?>-error" <?= isset($errors[$key]) ? 'aria-invalid="true"' : '' ?>></label><span id="<?= e($key) ?>-error" class="error"><?= e($errors[$key] ?? '') ?></span><?php endforeach; ?>
<label for="password">Mật khẩu<input id="password" name="password" type="password" required autocomplete="new-password" minlength="8" aria-describedby="password-help password-error"></label><small class="muted" id="password-help">Ít nhất 8 ký tự. Mật khẩu không được hiển thị lại khi form có lỗi.</small><span class="error" id="password-error"><?= e($errors['password'] ?? '') ?></span>
<label for="password_confirm">Nhập lại mật khẩu<input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password" aria-describedby="confirm-error"></label><span class="error" id="confirm-error"><?= e($errors['password_confirm'] ?? '') ?></span><button class="btn">Tạo tài khoản</button></form><p>Đã có tài khoản? <a href="login.php">Đăng nhập</a></p></section>
<?php require __DIR__ . '/partials/footer.php'; ?>
