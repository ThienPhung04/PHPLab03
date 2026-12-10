<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET', 'POST']);
$me = require_login($pdo);
$item = require_manage_item($pdo, $me, $_GET['id'] ?? null);
$data = array_intersect_key($item, array_flip(['title', 'description', 'category', 'location', 'found_date']));
$errors = []; $editing = true;
if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST); $data = $result['data']; $errors = $result['errors'];
    $newPhoto = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) $errors['photo'] = $up['error'];
        $newPhoto = $up['name'];
    }
    if (!$errors) {
        try {
            $photo = $newPhoto ?? $item['photo'];
            $stmt = $pdo->prepare('UPDATE items SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ? WHERE id = ?');
            $stmt->execute([$data['title'], $data['description'], $data['category'], $data['location'], $data['found_date'], $photo, $item['id']]);
            if ($newPhoto !== null) delete_upload('items', $item['photo']);
            flash('success', 'Đã lưu thay đổi của tin.');
            redirect_to('item.php?id=' . $item['id']);
        } catch (PDOException $error) {
            delete_upload('items', $newPhoto); error_log($error->getMessage());
            $errors['form'] = 'Không cập nhật được tin. Vui lòng thử lại.';
        }
    }
    http_response_code(422);
}
$pageTitle = 'Sửa tin nhặt được';
require __DIR__ . '/partials/header.php';
?><div class="page-title"><h1>Sửa tin nhặt được</h1><p class="intro">Cập nhật thông tin. Không chọn ảnh mới để giữ ảnh hiện tại.</p></div>
<?php require __DIR__ . '/partials/item_form.php'; require __DIR__ . '/partials/footer.php'; ?>
