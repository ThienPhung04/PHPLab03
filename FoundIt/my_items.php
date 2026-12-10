<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET']); $me = require_login($pdo);
$stmt = $pdo->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY found_date DESC, id DESC');
$stmt->execute([$me['id']]); $items = $stmt->fetchAll();
$open = count(array_filter($items, static fn(array $row): bool => $row['status'] === 'open'));
$pageTitle = 'Tin của tôi'; require __DIR__ . '/partials/header.php';
?>
<div class="page-head compact"><div><h1>Tin của tôi</h1><p class="intro">Bạn có <?= count($items) ?> tin: <?= $open ?> đang tìm chủ, <?= count($items) - $open ?> đã trả lại.</p></div><a class="btn" href="item_create.php">Đăng tin mới</a></div>
<?php if (!$items): ?><section class="panel empty"><h2>Bạn chưa đăng tin nào</h2><p>Nếu nhặt được đồ, hãy đăng ảnh và địa điểm để giúp người đánh mất.</p><a class="btn" href="item_create.php">Đăng tin đầu tiên</a></section><?php else: ?><section class="panel table-wrap"><table><caption class="sr-only">Tin do tài khoản hiện tại đăng</caption><thead><tr><th scope="col">Tin đăng</th><th scope="col">Nơi nhặt</th><th scope="col">Trạng thái</th><th scope="col">Quản lý</th></tr></thead><tbody><?php foreach ($items as $entry): ?><tr><td><a href="item.php?id=<?= (int) $entry['id'] ?>"><?= e($entry['title']) ?></a><small class="block muted"><?= e($entry['found_date']) ?></small></td><td><?= e($entry['location']) ?></td><td><span class="tag <?= $entry['status'] === 'returned' ? 'returned' : 'open' ?>"><?= e(STATUSES[$entry['status']]) ?></span></td><td><a class="text-link touch" href="item_edit.php?id=<?= (int) $entry['id'] ?>">Sửa tin</a></td></tr><?php endforeach; ?></tbody></table></section><?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
