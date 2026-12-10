<?php
// Cần có sẵn: $pdo, $pageTitle. Chỉ include SAU khi đã xử lý POST/redirect.
$me = current_user($pdo);
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'MiniShop') ?> · MiniShop</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="index.php">🛒 MiniShop</a>
    <nav class="nav">
      <a href="index.php">Sản phẩm</a>
      <?php if (is_admin($me)): ?>
        <a href="product_create.php">+ Thêm sản phẩm</a>
        <a href="admin_users.php">Quản lý user</a>
      <?php endif; ?>
    </nav>
    <div class="account">
      <?php if ($me): ?>
        <a class="me" href="profile.php">
          <?php if ($me['avatar']): ?>
            <img class="avatar sm" src="<?= e(upload_url('avatars', $me['avatar'])) ?>" alt="">
          <?php else: ?>
            <span class="avatar sm initial"><?= e(mb_substr($me['full_name'], 0, 1)) ?></span>
          <?php endif; ?>
          <span><?= e($me['username']) ?></span>
          <span class="role role-<?= e($me['role']) ?>"><?= e($me['role']) ?></span>
        </a>
        <form method="post" action="logout.php" class="inline">
          <?= csrf_field() ?>
          <button class="btn ghost sm">Đăng xuất</button>
        </form>
      <?php else: ?>
        <a class="btn ghost sm" href="login.php">Đăng nhập</a>
        <a class="btn sm" href="register.php">Đăng ký</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="wrap">
<?php foreach (take_flashes() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
