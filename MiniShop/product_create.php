<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_role($pdo, 'admin');          // chỉ admin được thêm
 
$data   = ['name' => '', 'price' => '', 'qty' => '0'];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $result = validate_product($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];
 
    $image = null;
    if (!$errors) {                          // dữ liệu đúng rồi mới nhận file
        $up = save_uploaded_image($_FILES['image'] ?? null, 'products', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['image'] = $up['error'];
        }
        $image = $up['name'];
    }
 
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, price, qty, image, created_by) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$data['name'], $data['price'], $data['qty'], $image, $me['id']]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', "Đã thêm sản phẩm #$newId: {$data['name']}.");
            redirect_to('index.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            delete_upload('products', $image);   // DB lỗi -> dọn file vừa lưu
            $errors['form'] = 'Không lưu được sản phẩm. Vui lòng thử lại.';
        }
    }
}
 
$pageTitle = 'Thêm sản phẩm';
$submitLabel = 'Lưu sản phẩm';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Thêm sản phẩm</h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/product_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
