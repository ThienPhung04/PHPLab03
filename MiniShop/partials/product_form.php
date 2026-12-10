<?php
// Form dùng chung cho Thêm và Sửa.
// Cần có: $data (name, price, qty), $errors, $submitLabel; tuỳ chọn: $currentImage.
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
 
  <label>Tên sản phẩm
    <input name="name" value="<?= e($data['name']) ?>" required maxlength="120">
  </label>
  <?php if (isset($errors['name'])): ?><p class="err"><?= e($errors['name']) ?></p><?php endif; ?>
 
  <div class="row2">
    <div>
      <label>Giá (đồng)
        <input name="price" type="number" min="1000" step="1000" value="<?= e($data['price']) ?>" required>
      </label>
      <?php if (isset($errors['price'])): ?><p class="err"><?= e($errors['price']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Số lượng
        <input name="qty" type="number" min="0" value="<?= e($data['qty']) ?>" required>
      </label>
      <?php if (isset($errors['qty'])): ?><p class="err"><?= e($errors['qty']) ?></p><?php endif; ?>
    </div>
  </div>
 
  <label>Ảnh sản phẩm (JPG/PNG/WEBP, tối đa 2 MB)
    <input type="file" name="image" accept="image/*">
  </label>
  <?php if (isset($errors['image'])): ?><p class="err"><?= e($errors['image']) ?></p><?php endif; ?>
 
  <?php if (!empty($currentImage)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('products', $currentImage)) ?>" alt="Ảnh hiện tại">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Xoá ảnh hiện tại</label>
    </div>
  <?php endif; ?>
 
  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="index.php">Huỷ</a>
  </div>
</form>
