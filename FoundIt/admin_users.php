<?php
require __DIR__ . '/lib/bootstrap.php'; allow_methods(['GET', 'POST']);
$me = require_role($pdo, 'admin');
if (is_post()) {
    verify_csrf(); $id = positive_id($_POST['id'] ?? null); $role = input_text($_POST, 'role');
    if ($id === false || !in_array($role, ['user', 'admin'], true)) fail(422, 'Tài khoản hoặc vai trò không hợp lệ.');
    if ($id === (int) $me['id']) fail(422, 'Bạn không thể tự đổi vai trò của mình.');
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?'); $stmt->execute([$id]);
    if (!$stmt->fetch()) fail(404, 'Tài khoản không tồn tại.');
    $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?'); $stmt->execute([$role, $id]);
    flash('success', 'Đã cập nhật vai trò tài khoản.'); redirect_to('admin_users.php');
}
$users = $pdo->query('SELECT u.id, u.username, u.email, u.full_name, u.role, COUNT(i.id) AS item_count FROM users u LEFT JOIN items i ON i.user_id = u.id GROUP BY u.id, u.username, u.email, u.full_name, u.role ORDER BY u.id')->fetchAll();
$pageTitle = 'Quản lý người dùng'; require __DIR__ . '/partials/header.php';
?>
<div class="page-title"><h1>Quản lý người dùng</h1><p class="intro">Xem số tin đã đăng và thay đổi quyền quản trị. Không thể tự đổi vai trò của bạn.</p></div>
<section class="panel table-wrap"><table><caption class="sr-only">Người dùng và vai trò</caption><thead><tr><th scope="col">Người dùng</th><th scope="col">Email</th><th scope="col">Vai trò</th><th scope="col">Số tin</th><th scope="col">Thay đổi quyền</th></tr></thead><tbody><?php foreach ($users as $user): ?><tr><td><?= e($user['full_name']) ?><small class="block muted">@<?= e($user['username']) ?></small></td><td><?= e($user['email']) ?></td><td><span class="tag"><?= e($user['role']) ?></span></td><td><?= (int) $user['item_count'] ?></td><td><?php if ((int) $user['id'] === (int) $me['id']): ?><span class="muted">Tài khoản của bạn</span><?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><input type="hidden" name="role" value="<?= $user['role'] === 'admin' ? 'user' : 'admin' ?>"><button class="btn secondary small"><?= $user['role'] === 'admin' ? 'Hạ xuống user' : 'Nâng lên admin' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></section>
<?php require __DIR__ . '/partials/footer.php'; ?>
