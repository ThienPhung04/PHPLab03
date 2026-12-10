<?php $me = current_user($pdo); $route = basename($_SERVER['SCRIPT_NAME']); ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Đồ thất lạc trong trường') ?> | FoundIt</title><meta name="description" content="Đăng tin nhặt được đồ, tìm kiếm và kết nối để trả lại đồ thất lạc trong khuôn viên trường.">
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="assets/style.css"></head>
<body><a class="skip" href="#content">Đến nội dung</a><div class="wrap"><header class="site-header">
<a class="brand" href="index.php"><svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true"><rect x="2" y="2" width="24" height="24" rx="8" fill="currentColor"/><path d="M9 19V9h10M9 14h7" stroke="white" stroke-width="2.5" fill="none" stroke-linecap="round"/></svg>FoundIt</a>
<nav aria-label="Điều hướng chính"><a href="index.php" <?= $route === 'index.php' ? 'aria-current="page"' : '' ?>>Tìm đồ</a>
<?php if ($me): ?><a href="my_items.php" <?= $route === 'my_items.php' ? 'aria-current="page"' : '' ?>>Tin của tôi</a><?php endif; ?>
<?php if (is_admin($me)): ?><a href="admin_users.php" <?= $route === 'admin_users.php' ? 'aria-current="page"' : '' ?>>Người dùng</a><?php endif; ?></nav>
<div class="account"><?php if ($me): ?><a class="profile-link" href="profile.php"><?php if ($me['avatar']): ?><img class="avatar" src="<?= e(upload_url('avatars', $me['avatar'])) ?>" alt=""><?php endif; ?><?= e($me['full_name']) ?><span class="tag small"><?= e($me['role']) ?></span></a><form action="logout.php" method="post"><?= csrf_field() ?><button class="btn secondary small">Đăng xuất</button></form>
<?php else: ?><a class="text-link" href="login.php">Đăng nhập</a><a class="btn small" href="register.php">Tạo tài khoản</a><?php endif; ?></div></header>
<main id="content"><?php foreach (take_flashes() as $flash): ?><p class="notice <?= $flash['type'] === 'error' ? 'error-summary' : '' ?>" role="status"><?= e($flash['message']) ?></p><?php endforeach; ?>
