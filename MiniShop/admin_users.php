<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_role($pdo, 'admin');
 
// POST: đổi vai trò một user
if (is_post()) {
    verify_csrf();
    $id   = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $role = (string)($_POST['role'] ?? '');
 
    if ($id === false || !in_array($role, ['admin', 'user'], true)) {
        flash('error', 'Dữ liệu không hợp lệ.');
    } elseif ($id === (int)$me['id']) {
        flash('error', 'Bạn không thể tự đổi vai trò của chính mình.');
    } else {
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
        flash('success', $stmt->rowCount() === 1
            ? "Đã đổi vai trò user #$id thành $role."
            : "Không có thay đổi cho user #$id.");
    }
    redirect_to('admin_users.php');
}
 
$users = $pdo->query(
    'SELECT u.id, u.username, u.email, u.full_name, u.role, u.avatar, u.created_at,
            COUNT(p.id) AS products
     FROM users u LEFT JOIN products p ON p.created_by = u.id
     GROUP BY u.id ORDER BY u.id'
)->fetchAll();                               // không có dữ liệu người dùng -> query() là đủ
 
$pageTitle = 'Quản lý user';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Quản lý người dùng</h1><p class="muted"><?= count($users) ?> tài khoản</p></div>
</section>
<div class="panel table-wrap">
<table class="table">
  <thead><tr><th>#</th><th>Người dùng</th><th>Email</th><th>Vai trò</th><th>SP đã tạo</th><th>Ngày tạo</th><th>Đổi vai trò</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= (int)$u['id'] ?></td>
      <td class="user-cell">
        <?php if ($u['avatar']): ?>
          <img class="avatar sm" src="<?= e(upload_url('avatars', $u['avatar'])) ?>" alt="">
        <?php else: ?>
          <span class="avatar sm initial"><?= e(mb_substr($u['full_name'], 0, 1)) ?></span>
        <?php endif; ?>
        <span><strong><?= e($u['username']) ?></strong><br><span class="muted small"><?= e($u['full_name']) ?></span></span>
      </td>
      <td><?= e($u['email']) ?></td>
      <td><span class="role role-<?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
      <td><?= (int)$u['products'] ?></td>
      <td class="small"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
      <td>
        <?php if ((int)$u['id'] === (int)$me['id']): ?>
          <span class="muted small">(bạn)</span>
        <?php else: ?>
          <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
            <button class="btn sm ghost"><?= $u['role'] === 'admin' ? 'Hạ xuống user' : 'Nâng lên admin' ?></button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
