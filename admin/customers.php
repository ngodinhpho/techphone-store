<?php
require_once __DIR__ . '/../app/bootstrap.php';
$me = require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$role = in_array($_GET['role'] ?? '', ['user', 'admin'], true) ? $_GET['role'] : '';
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(u.ten LIKE ? OR u.email LIKE ? OR u.so_dien_thoai LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($role) { $where[] = 'u.vai_tro = ?'; $params[] = $role; }
$from = ' FROM nguoi_dung u WHERE ' . implode(' AND ', $where);
$pager = paginate((int) db_val('SELECT COUNT(*)' . $from, $params), cfg('shop.admin_per_page'), (int) ($_GET['page'] ?? 1));
$rows = db_all("SELECT u.*, (SELECT COUNT(*) FROM don_hang d WHERE d.ma_nd = u.ma_nd) AS so_don,
        (SELECT COALESCE(SUM(d.tong_tien),0) FROM don_hang d WHERE d.ma_nd = u.ma_nd AND d.trang_thai = 'da_giao') AS da_chi" . $from . ' ORDER BY u.ma_nd DESC LIMIT ? OFFSET ?', array_merge($params, [$pager['per_page'], $pager['offset']]));

$page_title = 'Khách hàng';
$admin_active = 'customers';
require ROOT_PATH . '/views/admin/header.php';
?>
<div class="toolbar">
  <form class="d-flex flex-wrap gap-2" method="get">
    <input class="form-control" style="width:260px" type="search" name="q" value="<?= e($q) ?>" placeholder="Tên, email, SĐT…">
    <select class="form-select w-auto" name="role" onchange="this.form.submit()"><option value="">Mọi vai trò</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Khách hàng</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Quản trị viên</option></select>
    <button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
  </form>
</div>
<div class="card"><div class="table-responsive"><table class="table table-tp">
  <thead><tr><th>Khách hàng</th><th>Đơn hàng</th><th>Đã chi tiêu</th><th>Hạng thành viên</th><th>Vai trò</th><th class="text-end">Thao tác</th></tr></thead><tbody>
  <?php foreach ($rows as $u): $self = (int) $u['ma_nd'] === (int) $me['ma_nd']; ?>
    <tr>
      <td><div class="d-flex align-items-center gap-3"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['ten'], 0, 1))) ?></span>
        <div><div class="fw-semibold"><?= e($u['ten']) ?><?= $self ? ' <span class="badge badge-soft bg-primary">Bạn</span>' : '' ?></div><div class="small text-muted"><?= e($u['email']) ?><?= $u['so_dien_thoai'] ? ' · ' . e($u['so_dien_thoai']) : '' ?></div></div></div></td>
      <td><?= (int) $u['so_don'] ?></td>
      <td><?= money($u['da_chi']) ?></td>
      <td><form class="d-flex gap-1" action="<?= url('actions/admin/customer.php') ?>" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="rank"><input type="hidden" name="user_id" value="<?= $u['ma_nd'] ?>">
        <select class="form-select form-select-sm w-auto" name="rank" aria-label="Hạng thành viên">
          <option value="">Chưa có hạng</option>
          <?php foreach (cfg('ranks') as $k => $r): ?><option value="<?= $k ?>" <?= $u['hang_thanh_vien'] === $k ? 'selected' : '' ?>><?= e($r['label']) ?> (−<?= $r['discount'] ?>%)</option><?php endforeach; ?>
        </select><button class="btn btn-sm btn-outline-primary" title="Lưu hạng"><i class="fa-solid fa-check"></i></button></form></td>
      <td><span class="badge badge-soft bg-<?= $u['vai_tro'] === 'admin' ? 'primary' : 'secondary' ?>"><?= $u['vai_tro'] === 'admin' ? 'Quản trị' : 'Khách hàng' ?></span></td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#pwModal" data-user="<?= $u['ma_nd'] ?>" data-name="<?= e($u['ten']) ?>" title="Đặt lại mật khẩu"><i class="fa-solid fa-key"></i></button>
        <?php if (!$self): ?>
          <form class="d-inline" action="<?= url('actions/admin/customer.php') ?>" method="post" data-confirm="<?= $u['vai_tro'] === 'admin' ? 'Hạ quyền quản trị của tài khoản này?' : 'Cấp quyền quản trị cho tài khoản này?' ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= $u['ma_nd'] ?>"><input type="hidden" name="role" value="<?= $u['vai_tro'] === 'admin' ? 'user' : 'admin' ?>">
            <button class="btn btn-sm btn-outline-secondary"><?= $u['vai_tro'] === 'admin' ? 'Hạ quyền' : 'Cấp quyền admin' ?></button></form>
          <form class="d-inline" action="<?= url('actions/admin/customer.php') ?>" method="post" data-confirm="Xoá tài khoản “<?= e($u['ten']) ?>”? Đơn hàng cũ vẫn được giữ lại.">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= $u['ma_nd'] ?>">
            <button class="btn btn-sm btn-outline-danger" title="Xoá"><i class="fa-regular fa-trash-can"></i></button></form>
        <?php endif; ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="fa-solid fa-users"></i><h5>Không có tài khoản phù hợp</h5></div></td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="pwModal" tabindex="-1" aria-labelledby="pwTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" style="background:var(--tp-surface)" action="<?= url('actions/admin/customer.php') ?>" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="user_id" id="pwUser">
  <div class="modal-header"><h5 class="modal-title" id="pwTitle">Đặt lại mật khẩu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
  <div class="modal-body d-grid gap-3">
    <p class="mb-0 text-muted">Đặt mật khẩu mới cho <strong id="pwName"></strong>. Hãy báo mật khẩu này cho khách qua kênh an toàn.</p>
    <div><label class="form-label" for="pwNew">Mật khẩu mới</label><input class="form-control" id="pwNew" type="password" name="new_password" minlength="6" required autocomplete="new-password"></div>
    <div><label class="form-label" for="pwConfirm">Nhập lại mật khẩu</label><input class="form-control" id="pwConfirm" type="password" name="confirm_password" required autocomplete="new-password"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button class="btn btn-primary">Lưu mật khẩu</button></div>
</form></div></div>
<?php include ROOT_PATH . '/views/partials/pagination.php';
$extra_scripts = '<script>document.getElementById("pwModal").addEventListener("show.bs.modal", e => { pwUser.value = e.relatedTarget.dataset.user; pwName.textContent = e.relatedTarget.dataset.name; pwNew.value = pwConfirm.value = ""; });</script>';
require ROOT_PATH . '/views/admin/footer.php';
