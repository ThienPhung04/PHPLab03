<?php
// Giai đoạn 1: kiểm tra kết nối PDO. Xoá file này khi đưa lên server thật.
require __DIR__ . '/lib/bootstrap.php';
 
$version  = $pdo->query('SELECT VERSION()')->fetchColumn();
$products = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$users    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><title>DB test</title>
<link rel="stylesheet" href="assets/style.css"></head>
<body><main class="wrap">
  <section class="panel" style="max-width:560px;margin:40px auto">
    <h1>✅ Kết nối PDO thành công</h1>
    <table class="table">
      <tr><th>Driver</th><td><?= e($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) ?></td></tr>
      <tr><th>Server version</th><td><?= e($version) ?></td></tr>
      <tr><th>Database</th><td><?= e($config['db']['name']) ?></td></tr>
      <tr><th>Số sản phẩm</th><td><?= $products ?></td></tr>
      <tr><th>Số người dùng</th><td><?= $users ?></td></tr>
    </table>
    <p><a class="btn" href="index.php">Mở trang sản phẩm →</a></p>
  </section>
</main></body></html>
