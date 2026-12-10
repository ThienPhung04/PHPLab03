<?php
require __DIR__ . '/lib/bootstrap.php';
if (current_user($pdo)) {
    redirect_to('index.php');                // đã đăng nhập thì không cần đăng ký
}
 
$data   = ['username' => '', 'email' => '', 'full_name' => ''];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $data['username']  = trim((string)($_POST['username'] ?? ''));
    $data['email']     = trim((string)($_POST['email'] ?? ''));
    $data['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');
 
    // 1) Validation quen thuộc
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $data['username'])) {
        $errors['username'] = 'Username 3–30 ký tự: chữ không dấu, số hoặc dấu _.';
    }
    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Email không hợp lệ.';
    }
    if (mb_strlen($data['full_name']) < 2 || mb_strlen($data['full_name']) > 100) {
        $errors['full_name'] = 'Họ tên từ 2 đến 100 ký tự.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Mật khẩu tối thiểu 8 ký tự.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Xác nhận mật khẩu không khớp.';
    }
 
    // 2) Username / email đã có ai dùng chưa?
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$data['username'], $data['email']]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $data['username']) === 0) {
                $errors['username'] = 'Username đã được sử dụng.';
            }
            if (strcasecmp($row['email'], $data['email']) === 0) {
                $errors['email'] = 'Email đã được sử dụng.';
            }
        }
    }
 
    // 3) Băm mật khẩu + INSERT. Role KHÔNG lấy từ form: luôn là 'user'.
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, full_name, password_hash, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['username'], $data['email'], $data['full_name'],
                password_hash($password, PASSWORD_DEFAULT), 'user',
            ]);
            flash('success', 'Đăng ký thành công. Mời bạn đăng nhập.');
            redirect_to('login.php');
        } catch (PDOException $ex) {
            // UNIQUE là lớp chặn cuối cùng (hai người đăng ký cùng lúc)
            if ($ex->getCode() === '23000') {
                $errors['username'] = 'Username hoặc email vừa được người khác sử dụng.';
            } else {
                error_log($ex->getMessage());
                $errors['form'] = 'Không tạo được tài khoản. Vui lòng thử lại.';
            }
        }
    }
}
 
$pageTitle = 'Đăng ký';
require __DIR__ . '/partials/header.php';
?>
<section class="auth-box panel">
  <h1>Tạo tài khoản</h1>
  <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($data['username']) ?>" autocomplete="username"></label>
    <?php if (isset($errors['username'])): ?><p class="err"><?= e($errors['username']) ?></p><?php endif; ?>
 
    <label>Email <input name="email" type="email" value="<?= e($data['email']) ?>"></label>
    <?php if (isset($errors['email'])): ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?>
 
    <label>Họ và tên <input name="full_name" value="<?= e($data['full_name']) ?>"></label>
    <?php if (isset($errors['full_name'])): ?><p class="err"><?= e($errors['full_name']) ?></p><?php endif; ?>
 
    <label>Mật khẩu <input name="password" type="password" autocomplete="new-password"></label>
    <?php if (isset($errors['password'])): ?><p class="err"><?= e($errors['password']) ?></p><?php endif; ?>
 
    <label>Nhập lại mật khẩu <input name="password_confirm" type="password" autocomplete="new-password"></label>
    <?php if (isset($errors['password_confirm'])): ?><p class="err"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
 
    <button class="btn block">Đăng ký</button>
  </form>
  <p class="muted center">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
