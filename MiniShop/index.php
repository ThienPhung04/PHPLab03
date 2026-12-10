<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);
 
// 1) Đọc tham số GET
$q    = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$sort = (string)($_GET['sort'] ?? 'newest');
 
// 2) Tên cột KHÔNG bind được -> so với whitelist
$sorts = [
    'newest'     => 'p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
];
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}
 
// 3) Đếm tổng số dòng (dữ liệu người dùng -> prepare)
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE p.name LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
 
$perPage = $config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;
 
// 4) Lấy đúng một trang: LIMIT/OFFSET phải là số nguyên -> PARAM_INT
$sql = "SELECT p.id, p.name, p.price, p.qty, p.image, u.username AS creator
        FROM products p LEFT JOIN users u ON u.id = p.created_by
        $where ORDER BY {$sorts[$sort]} LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
 
$pageTitle = 'Sản phẩm';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Danh sách sản phẩm</h1>
    <p class="muted"><?= $total ?> sản phẩm<?= $q !== '' ? ' khớp với “' . e($q) . '”' : '' ?></p>
  </div>
  <?php if (is_admin($me)): ?>
    <a class="btn" href="product_create.php">+ Thêm sản phẩm</a>
  <?php endif; ?>
</section>
 
<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên sản phẩm...">
  <select name="sort">
    <?php foreach (['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng dần', 'price_desc' => 'Giá giảm dần', 'name' => 'Tên A→Z'] as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Tìm</button>
  <?php if ($q !== ''): ?><a class="btn ghost" href="index.php">Xoá lọc</a><?php endif; ?>
</form>
 
<?php if (!$products): ?>
  <div class="panel empty">Không tìm thấy sản phẩm nào.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($products as $p): ?>
      <article class="card">
        <div class="thumb">
          <?php if ($p['image']): ?>
            <img src="<?= e(upload_url('products', $p['image'])) ?>" alt="<?= e($p['name']) ?>">
          <?php else: ?>
            <span class="noimg">Chưa có ảnh</span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <h3><?= e($p['name']) ?></h3>
          <p class="price"><?= format_vnd($p['price']) ?></p>
          <p class="muted small">
            <?= $p['qty'] > 0 ? 'Còn ' . (int)$p['qty'] . ' sản phẩm' : '<span class="out">Hết hàng</span>' ?>
            · #<?= (int)$p['id'] ?>
          </p>
          <?php if (is_admin($me)): ?>
            <div class="actions">
              <a class="btn sm ghost" href="product_edit.php?id=<?= (int)$p['id'] ?>">Sửa</a>
              <form method="post" action="product_delete.php" class="inline"
                    onsubmit="return confirm('Xoá sản phẩm này?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button class="btn sm danger">Xoá</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
 
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php $url = 'index.php?' . http_build_query(['q' => $q, 'sort' => $sort, 'page' => $i]); ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
