<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET']);
$item = item_by_id($pdo, $_GET['id'] ?? null);
$me = current_user($pdo); $pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<a class="back-link" href="index.php">← Danh sách tin</a><section class="detail-layout"><div><img class="detail-photo" src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>"></div><article class="panel detail-body"><div class="tags"><span class="tag"><?= e(CATEGORIES[$item['category']] ?? 'Khác') ?></span><span class="tag <?= $item['status'] === 'returned' ? 'returned' : 'open' ?>"><?= e(STATUSES[$item['status']]) ?></span></div><h1><?= e($item['title']) ?></h1><p class="description"><?= nl2br(e($item['description'])) ?></p>
<dl><div><dt>Nơi nhặt</dt><dd><?= e($item['location']) ?></dd></div><div><dt>Ngày nhặt</dt><dd><?= e(date('d/m/Y', strtotime($item['found_date']))) ?></dd></div><div><dt>Người đăng</dt><dd><?= e($item['owner_name']) ?></dd></div></dl>
<section class="contact"><h2>Liên hệ nhận lại đồ</h2><?php if ($me): ?><p>Hãy mô tả đặc điểm riêng để người đăng xác minh món đồ của bạn.</p><a href="mailto:<?= e($item['owner_email']) ?>"><?= e($item['owner_email']) ?></a><?php else: ?><p>Đăng nhập để xem email liên hệ của người đăng.</p><a class="btn secondary" href="login.php">Đăng nhập để liên hệ</a><?php endif; ?></section>
<?php if (can_manage_item($me, $item)): ?><div class="actions"><a class="btn" href="item_edit.php?id=<?= (int) $item['id'] ?>">Sửa tin</a><form method="post" action="item_status.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="status" value="<?= $item['status'] === 'open' ? 'returned' : 'open' ?>"><button class="btn secondary"><?= $item['status'] === 'open' ? 'Đánh dấu đã trả' : 'Mở lại tin' ?></button></form><form method="post" action="item_delete.php" onsubmit="return confirm('Xóa tin này và ảnh đính kèm?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="btn danger">Xóa tin</button></form></div><?php endif; ?>
</article></section><?php require __DIR__ . '/partials/footer.php'; ?>
