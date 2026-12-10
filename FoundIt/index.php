<?php
require __DIR__ . '/lib/bootstrap.php';
allow_methods(['GET']);
$q = trim(input_text($_GET, 'q'));
$category = input_text($_GET, 'category');
$status = input_text($_GET, 'status', 'open');
if (!isset(CATEGORIES[$category])) $category = '';
if (!in_array($status, ['open', 'returned', 'all'], true)) $status = 'open';
$conditions = []; $params = [];
if ($q !== '') { $conditions[] = '(i.title LIKE :title_query OR i.location LIKE :location_query)'; $params[':title_query'] = '%' . $q . '%'; $params[':location_query'] = '%' . $q . '%'; }
if ($category !== '') { $conditions[] = 'i.category = :category'; $params[':category'] = $category; }
if ($status !== 'all') { $conditions[] = 'i.status = :status'; $params[':status'] = $status; }
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare('SELECT COUNT(*) FROM items i' . $where);
$stmt->execute($params); $total = (int) $stmt->fetchColumn();
$perPage = $config['per_page']; $pages = max(1, (int) ceil($total / $perPage));
$rawPage = positive_id($_GET['page'] ?? '1'); $page = min($pages, $rawPage === false ? 1 : $rawPage);
$stmt = $pdo->prepare('SELECT i.*, u.full_name AS owner_name FROM items i JOIN users u ON u.id = i.user_id' . $where . ' ORDER BY i.found_date DESC, i.id DESC LIMIT :limit OFFSET :offset');
foreach ($params as $key => $value) $stmt->bindValue($key, $value);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT); $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute(); $items = $stmt->fetchAll();
$pageTitle = 'Tìm đồ thất lạc trong trường';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><div><p class="eyebrow">CAMPUS LOST & FOUND</p><h1>Tìm lại đồ,<br>kết nối lại niềm vui.</h1><p class="intro">Bạn nhặt được đồ trong trường? Đăng một tin để giúp món đồ trở về đúng người.</p></div><a class="btn" href="item_create.php">Đăng tin nhặt được</a></section>
<form class="panel filters" action="index.php" method="get"><label for="q">Tìm theo đồ vật hoặc địa điểm<input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Ví, tai nghe, thư viện..."></label>
<label for="filter-category">Danh mục<select id="filter-category" name="category"><option value="">Tất cả danh mục</option><?php foreach (CATEGORIES as $key => $label): ?><option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
<label for="status">Trạng thái<select id="status" name="status"><option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Đang tìm chủ</option><option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Đã trả lại</option><option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Mọi trạng thái</option></select></label><button class="btn">Tìm kiếm</button></form>
<div class="section-title"><h2><?= $status === 'returned' ? 'Những món đồ đã trở về' : 'Các tin nhặt được đồ' ?></h2><span class="muted"><?= $total ?> tin · Trang <?= $page ?>/<?= $pages ?></span></div>
<?php if (!$items): ?><section class="panel empty"><h2>Chưa tìm thấy tin phù hợp</h2><p>Thử từ khóa khác hoặc mở rộng bộ lọc.</p><a class="btn secondary" href="index.php">Xóa bộ lọc</a></section><?php else: ?>
<section class="item-grid" aria-label="Danh sách tin"><?php foreach ($items as $entry): ?><article class="item-card"><a href="item.php?id=<?= (int) $entry['id'] ?>" class="photo-link" tabindex="-1" aria-hidden="true"><img src="<?= e(upload_url('items', $entry['photo'])) ?>" alt="" loading="lazy" width="480" height="320"></a><div class="card-body"><div class="tags"><span class="tag"><?= e(CATEGORIES[$entry['category']] ?? 'Khác') ?></span><span class="tag <?= $entry['status'] === 'returned' ? 'returned' : 'open' ?>"><?= e(STATUSES[$entry['status']]) ?></span></div><h3><a href="item.php?id=<?= (int) $entry['id'] ?>"><?= e($entry['title']) ?></a></h3><p class="muted"><?= e($entry['location']) ?></p><p class="card-meta">Nhặt ngày <?= e(date('d/m/Y', strtotime($entry['found_date']))) ?> · <?= e($entry['owner_name']) ?></p><a class="text-link" href="item.php?id=<?= (int) $entry['id'] ?>">Xem chi tiết <span aria-hidden="true">→</span></a></div></article><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($pages > 1): ?><nav class="pager" aria-label="Phân trang"><?php for ($n = 1; $n <= $pages; $n++): ?><a href="<?= e('index.php?' . http_build_query(['q' => $q, 'category' => $category, 'status' => $status, 'page' => $n])) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a><?php endfor; ?></nav><?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
