<?php
require_once __DIR__ . '/app/bootstrap.php';
$user = require_login();

$tab = in_array($_GET['tab'] ?? '', ['profile', 'orders', 'addresses', 'password'], true) ? $_GET['tab'] : 'profile';
$spent = user_total_spent((int) $user['ma_nd']);
$ranks = cfg('ranks');
$nextRank = null;
foreach ($ranks as $key => $r) { if ($spent < $r['min_spent']) { $nextRank = [$key, $r]; break; } }
$progress = $nextRank ? min(100, round($spent / $nextRank[1]['min_spent'] * 100)) : 100;

$orders = $tab === 'orders' ? db_all('SELECT ma_dh, ngay_dat_hang, tong_tien, trang_thai, trang_thai_yeu_cau, da_thanh_toan, phuong_thuc_thanh_toan,
        (SELECT COUNT(*) FROM chi_tiet_don_hang c WHERE c.ma_dh = d.ma_dh) AS so_mon FROM don_hang d WHERE ma_nd = ? ORDER BY ngay_dat_hang DESC', [$user['ma_nd']]) : [];
$addresses = $tab === 'addresses' ? db_all('SELECT * FROM dia_chi WHERE ma_nd = ? ORDER BY mac_dinh DESC, ma_dc DESC', [$user['ma_nd']]) : [];

$page_title = 'Tài khoản của tôi';
$crumbs = [['Tài khoản', null]];
$nav = ['profile' => ['Thông tin cá nhân', 'fa-regular fa-user'], 'orders' => ['Đơn hàng của tôi', 'fa-solid fa-box'], 'addresses' => ['Sổ địa chỉ', 'fa-solid fa-location-dot'], 'password' => ['Đổi mật khẩu', 'fa-solid fa-lock']];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <div class="row g-4">
    <aside class="col-lg-3"><div class="card side-nav">
      <div class="d-flex align-items-center gap-3 p-3"><span class="avatar" style="width:48px;height:48px;font-size:1.1rem"><?= e(mb_strtoupper(mb_substr($user['ten'], 0, 1))) ?></span>
        <div class="lh-sm" style="min-width:0"><strong class="d-block text-truncate"><?= e($user['ten']) ?></strong><small class="text-muted text-truncate d-block"><?= e($user['email']) ?></small></div></div>
      <?php foreach ($nav as $key => [$label, $icon]): ?><a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= url('account.php?tab=' . $key) ?>"><i class="<?= $icon ?>"></i><?= $label ?></a><?php endforeach; ?>
      <?php if ($user['vai_tro'] === 'admin'): ?><a href="<?= url('admin/') ?>"><i class="fa-solid fa-gauge-high"></i>Trang quản trị</a><?php endif; ?>
    </div></aside>

    <div class="col-lg-9">
    <?php if ($tab === 'profile'): ?>
      <div class="card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><h5 class="mb-0">Hạng thành viên</h5><?= rank_badge($user['hang_thanh_vien']) ?></div>
        <p class="text-muted small mb-2">Tổng chi tiêu (đơn đã giao): <strong class="text-body"><?= money($spent) ?></strong>
          <?php if ($pct = rank_discount_percent($user['hang_thanh_vien'])): ?> · Bạn được giảm <strong><?= $pct ?>%</strong> cho mỗi đơn hàng<?php endif; ?></p>
        <div class="rank-progress"><div style="width:<?= $progress ?>%"></div></div>
        <p class="small text-muted mt-2 mb-0"><?= $nextRank ? 'Còn ' . money($nextRank[1]['min_spent'] - $spent) . ' nữa để lên hạng ' . e($nextRank[1]['label']) . ' (giảm ' . $nextRank[1]['discount'] . '%).' : 'Bạn đang ở hạng cao nhất. Cảm ơn bạn đã đồng hành!' ?></p>
      </div>
      <form class="card p-4" action="<?= url('actions/account.php') ?>" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h5 class="mb-3">Thông tin cá nhân</h5>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label" for="name">Họ và tên</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($user['ten']) ?>"></div>
          <div class="col-md-6"><label class="form-label" for="phone">Số điện thoại</label><input class="form-control" id="phone" name="phone" type="tel" value="<?= e($user['so_dien_thoai']) ?>"></div>
          <div class="col-12"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= e($user['email']) ?>" disabled><div class="form-text">Email dùng để đăng nhập nên không thể thay đổi.</div></div>
          <div class="col-12"><button class="btn btn-primary">Lưu thay đổi</button></div>
        </div>
      </form>

    <?php elseif ($tab === 'orders'): ?>
      <div class="card"><div class="p-4 pb-2"><h5 class="mb-0">Đơn hàng của tôi</h5></div>
      <?php if (!$orders): ?><div class="empty"><i class="fa-solid fa-box-open"></i><h5>Bạn chưa có đơn hàng nào</h5><a class="btn btn-primary mt-2" href="<?= url('products.php') ?>">Mua sắm ngay</a></div>
      <?php else: ?><div class="table-responsive"><table class="table table-tp align-middle">
        <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        <?php foreach ($orders as $o): ?><tr>
          <td class="fw-semibold">#<?= $o['ma_dh'] ?></td><td><?= fmt_date($o['ngay_dat_hang']) ?></td><td><?= (int) $o['so_mon'] ?> mặt hàng</td>
          <td class="fw-semibold"><?= money($o['tong_tien']) ?></td>
          <td><?= order_status_badge($o['trang_thai']) ?><?php if (in_array($o['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true)): ?><div class="small text-warning mt-1"><?= e(request_status_label($o['trang_thai_yeu_cau'])) ?></div><?php endif; ?></td>
          <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= url('order.php?id=' . $o['ma_dh']) ?>">Chi tiết</a></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?></div>

    <?php elseif ($tab === 'addresses'): ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Sổ địa chỉ</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addrModal" data-edit=""><i class="fa-solid fa-plus me-1"></i>Thêm địa chỉ</button></div>
      <?php if (!$addresses): ?><div class="empty card"><i class="fa-solid fa-location-dot"></i><h5>Chưa có địa chỉ nào</h5><p>Lưu địa chỉ để thanh toán nhanh hơn.</p></div><?php endif; ?>
      <div class="row g-3">
        <?php foreach ($addresses as $a): ?><div class="col-md-6"><div class="card p-3 h-100">
          <div class="d-flex justify-content-between"><strong><?= e($a['ten_nguoi_nhan']) ?></strong><?php if ($a['mac_dinh']): ?><span class="badge badge-soft bg-primary">Mặc định</span><?php endif; ?></div>
          <div class="text-muted small"><?= e($a['so_dien_thoai']) ?></div><div class="mt-1 mb-3"><?= e($a['dia_chi']) ?></div>
          <div class="mt-auto d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#addrModal" data-edit='<?= e(json_encode(['id' => $a['ma_dc'], 'name' => $a['ten_nguoi_nhan'], 'phone' => $a['so_dien_thoai'], 'address' => $a['dia_chi'], 'def' => (int) $a['mac_dinh']], JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
            <?php if (!$a['mac_dinh']): ?><form action="<?= url('actions/account.php') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="address_default"><input type="hidden" name="address_id" value="<?= $a['ma_dc'] ?>"><button class="btn btn-sm btn-outline-primary">Đặt mặc định</button></form><?php endif; ?>
            <form action="<?= url('actions/account.php') ?>" method="post" data-confirm="Xoá địa chỉ này?"><?= csrf_field() ?><input type="hidden" name="action" value="address_delete"><input type="hidden" name="address_id" value="<?= $a['ma_dc'] ?>"><button class="btn btn-sm btn-outline-danger">Xoá</button></form>
          </div></div></div><?php endforeach; ?>
      </div>
      <div class="modal fade" id="addrModal" tabindex="-1" aria-labelledby="addrTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" style="background:var(--tp-surface)" action="<?= url('actions/account.php') ?>" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="address_save"><input type="hidden" name="address_id" id="addrId" value="">
        <div class="modal-header"><h5 class="modal-title" id="addrTitle">Địa chỉ giao hàng</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
        <div class="modal-body d-grid gap-3">
          <div><label class="form-label" for="addrName">Họ tên người nhận</label><input class="form-control" id="addrName" name="name" required maxlength="100"></div>
          <div><label class="form-label" for="addrPhone">Số điện thoại</label><input class="form-control" id="addrPhone" name="phone" type="tel" required></div>
          <div><label class="form-label" for="addrAddress">Địa chỉ</label><textarea class="form-control" id="addrAddress" name="address" rows="2" required maxlength="255"></textarea></div>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="addrDef"><label class="form-check-label" for="addrDef">Đặt làm địa chỉ mặc định</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button class="btn btn-primary">Lưu địa chỉ</button></div>
      </form></div></div>

    <?php else: ?>
      <form class="card p-4" action="<?= url('actions/account.php') ?>" method="post" style="max-width:520px">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h5 class="mb-3">Đổi mật khẩu</h5>
        <?php foreach ([['current_password', 'Mật khẩu hiện tại', 'current-password'], ['new_password', 'Mật khẩu mới', 'new-password'], ['confirm_password', 'Nhập lại mật khẩu mới', 'new-password']] as [$n, $l, $ac]): ?>
          <div class="mb-3"><label class="form-label" for="<?= $n ?>"><?= $l ?></label><div class="input-icon"><input class="form-control" id="<?= $n ?>" type="password" name="<?= $n ?>" required <?= $n !== 'current_password' ? 'minlength="6"' : '' ?> autocomplete="<?= $ac ?>"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div></div>
        <?php endforeach; ?>
        <button class="btn btn-primary align-self-start">Cập nhật mật khẩu</button>
      </form>
    <?php endif; ?>
    </div>
  </div>
</div>
<?php
$extra_scripts = $tab === 'addresses' ? '<script>
document.getElementById("addrModal")?.addEventListener("show.bs.modal", e => {
  const d = e.relatedTarget?.dataset.edit ? JSON.parse(e.relatedTarget.dataset.edit) : {id: "", name: "", phone: "", address: "", def: 0};
  addrId.value = d.id; addrName.value = d.name; addrPhone.value = d.phone; addrAddress.value = d.address; addrDef.checked = !!d.def;
});
</script>' : '';
require ROOT_PATH . '/views/layout/footer.php';
