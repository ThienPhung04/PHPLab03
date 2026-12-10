<?php
require __DIR__ . '/lib/bootstrap.php'; allow_methods(['GET', 'POST']);
$me = require_login($pdo); $fullName = $me['full_name']; $errors = [];
if (is_post()) {
    verify_csrf(); $fullName = trim(input_text($_POST, 'full_name'));
    if (mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) $errors['full_name'] = 'Họ tên phải từ 2 đến 100 ký tự.';
    $newAvatar = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['avatar'] ?? null, 'avatars', $config['upload_max_bytes']);
        if (!$up['ok']) $errors['avatar'] = $up['error'];
        $newAvatar = $up['name'];
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, avatar = ? WHERE id = ?');
            $stmt->execute([$fullName, $newAvatar ?? $me['avatar'], $me['id']]);
            if ($newAvatar !== null) delete_upload('avatars', $me['avatar']);
            flash('success', 'Đã cập nhật hồ sơ.'); redirect_to('profile.php');
        } catch (PDOException $error) {
            delete_upload('avatars', $newAvatar); error_log($error->getMessage()); $errors['form'] = 'Không lưu được hồ sơ. Vui lòng thử lại.';
        }
    }
    http_response_code(422);
}
$pageTitle = 'Hồ sơ của tôi'; require __DIR__ . '/partials/header.php';
?>
<div class="page-title"><h1>Hồ sơ của tôi</h1><p class="intro">Bạn chỉ có thể chỉnh sửa hồ sơ của chính mình.</p></div>
<div class="profile-layout"><aside class="panel"><span class="tag"><?= e($me['role']) ?></span><?php if ($me['avatar']): ?><img class="profile-avatar" src="<?= e(upload_url('avatars', $me['avatar'])) ?>" alt="Ảnh đại diện"><?php endif; ?><h2><?= e($me['full_name']) ?></h2><p>@<?= e($me['username']) ?></p><p class="muted"><?= e($me['email']) ?></p></aside>
<form method="post" enctype="multipart/form-data" class="panel form-stack" novalidate><?= csrf_field() ?><?php if (isset($errors['form'])): ?><p class="error-summary"><?= e($errors['form']) ?></p><?php endif; ?><label for="full_name">Họ tên<input id="full_name" name="full_name" value="<?= e($fullName) ?>" required autocomplete="name"></label><span class="error"><?= e($errors['full_name'] ?? '') ?></span><label for="avatar">Ảnh đại diện<input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"></label><small class="muted">JPG, PNG hoặc WEBP, tối đa 2 MB.</small><span class="error"><?= e($errors['avatar'] ?? '') ?></span><button class="btn">Lưu hồ sơ</button></form></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
