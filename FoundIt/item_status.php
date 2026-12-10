<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['POST']);
$me = require_login($pdo); verify_csrf();
$item = require_manage_item($pdo, $me, $_POST['id'] ?? null);
$status = input_text($_POST, 'status');
if (!isset(STATUSES[$status])) fail(422, 'Trạng thái không hợp lệ.');
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$status, $item['id']]);
flash('success', $status === 'returned' ? 'Đã đánh dấu đồ vật được trả lại.' : 'Đã mở lại tin tìm chủ.');
redirect_to('item.php?id=' . $item['id']);
