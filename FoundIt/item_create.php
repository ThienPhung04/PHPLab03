<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET', 'POST']);
$me = require_login($pdo);
$data = ['title' => '', 'description' => '', 'category' => '', 'location' => '', 'found_date' => date('Y-m-d')];
$errors = []; $editing = false;
if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST); $data = $result['data']; $errors = $result['errors'];
    $photo = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes'], true);
        if (!$up['ok']) $errors['photo'] = $up['error'];
        $photo = $up['name'];
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO items (user_id, title, description, category, location, found_date, photo) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$me['id'], $data['title'], $data['description'], $data['category'], $data['location'], $data['found_date'], $photo]);
            $id = (int) $pdo->lastInsertId();
            flash('success', 'Đã đăng tin nhặt được đồ.');
            redirect_to('item.php?id=' . $id);
        } catch (PDOException $error) {
            delete_upload('items', $photo); error_log($error->getMessage());
            $errors['form'] = 'Không lưu được tin. Vui lòng thử lại.';
        }
    }
    http_response_code(422);
}
$pageTitle = 'Đăng tin nhặt được đồ';
require __DIR__ . '/partials/header.php';
?>
<div class="page-title"><h1>Đăng tin nhặt được đồ</h1><p class="intro">Thêm ảnh và thông tin để người đánh mất nhận ra đồ của mình.</p></div>
<?php require __DIR__ . '/partials/item_form.php'; require __DIR__ . '/partials/footer.php'; ?>
