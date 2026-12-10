<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_role($pdo, 'admin');
 
// 1) Tìm sản phẩm theo id (GET khi mở form, POST khi lưu đều mang id trên URL)
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}
if (!$product) {                             // fetch() trả false khi không có dòng nào
    http_response_code(404);
    $pageTitle = 'Không tìm thấy';
    require __DIR__ . '/partials/header.php';
    echo '<section class="panel center"><h1>404</h1><p>Sản phẩm không tồn tại.</p>'
       . '<a class="btn" href="index.php">Về danh sách</a></section>';
    require __DIR__ . '/partials/footer.php';
    exit;
}
 
$data   = ['name' => $product['name'], 'price' => $product['price'], 'qty' => $product['qty']];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $result = validate_product($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];
 
    $image = $product['image'];
    $newImage = null;
    if (!$errors) {
        $up = save_uploaded_image($_FILES['image'] ?? null, 'products', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['image'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $newImage = $up['name'];         // có ảnh mới -> thay ảnh cũ
            $image = $newImage;
        } elseif (!empty($_POST['remove_image'])) {
            $image = null;                   // không có ảnh mới nhưng tick "Xoá ảnh"
        }
    }
 
    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, qty = ?, image = ? WHERE id = ?');
        $stmt->execute([$data['name'], $data['price'], $data['qty'], $image, $product['id']]);
        if ($image !== $product['image']) {
            delete_upload('products', $product['image']);   // dọn ảnh cũ sau khi DB đã cập nhật
        }
        flash('success', "Đã cập nhật sản phẩm #{$product['id']}.");
        redirect_to('index.php');
    }
}
 
$pageTitle = 'Sửa sản phẩm';
$submitLabel = 'Cập nhật';
$currentImage = $product['image'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa sản phẩm #<?= (int)$product['id'] ?></h1></section>
<?php require __DIR__ . '/partials/product_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
