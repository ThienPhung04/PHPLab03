<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['POST']);
$me = require_login($pdo); verify_csrf();
$item = require_manage_item($pdo, $me, $_POST['id'] ?? null);
try {
    $stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
    $stmt->execute([$item['id']]);
    if ($stmt->rowCount() === 1) { delete_upload('items', $item['photo']); flash('success', 'Đã xóa tin và ảnh đính kèm.'); }
    redirect_to('my_items.php');
} catch (PDOException $error) {
    error_log($error->getMessage());
    fail(500, 'Không xóa được tin. Vui lòng thử lại.');
}
