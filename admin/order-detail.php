<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$o = order_find((int) ($_GET['id'] ?? 0));
if (!$o) abort(404, 'Không tìm thấy đơn hàng.');
$items = order_items((int) $o['ma_dh']);
$customer = $o['ma_nd'] ? db_one('SELECT ma_nd, ten, email, hang_thanh_vien FROM nguoi_dung WHERE ma_nd = ?', [$o['ma_nd']]) : null;
$next = ORDER_FLOW[$o['trang_thai']] ?? [];
$req = in_array($o['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true);

$page_title = 'Đơn hàng #' . $o['ma_dh'];
$admin_active = 'orders';
require ROOT_PATH . '/views/admin/header.php';
?>
<div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
  <a class="btn btn-outline-secondary btn-sm" href="<?= url('admin/orders.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Danh sách đơn</a>
  <?= order_status_badge($o['trang_thai']) ?><span class="text-muted small">Đặt lúc <?= fmt_date($o['ngay_dat_hang']) ?> · cập nhật <?= fmt_date($o['ngay_cap_nhat']) ?></span>
  <button class="btn btn-outline-secondary btn-sm ms-auto no-print" onclick="print()"><i class="fa-solid fa-print me-1"></i>In đơn</button>
</div>

<?php if ($req): ?>
<div class="alert alert-warning d-flex flex-wrap align-items-center gap-3">
  <div class="flex-fill"><strong><i class="fa-solid fa-bell me-1"></i><?= e(request_status_label($o['trang_thai_yeu_cau'])) ?></strong><br>Lý do khách hàng: “<?= e($o['ly_do_huy_tra']) ?>”</div>
  <form action="<?= url('actions/admin/order.php') ?>" method="post" class="d-flex gap-2 no-print">
    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['ma_dh'] ?>">
    <button class="btn btn-success" name="action" value="request_approve" data-confirm="Chấp nhận yêu cầu? Hàng sẽ được hoàn về kho.">Chấp nhận</button>
    <button class="btn btn-outline-danger" name="action" value="request_deny" data-confirm="Từ chối yêu cầu này?">Từ chối</button></form>
</div>
<?php elseif ($label = request_status_label($o['trang_thai_yeu_cau'])): ?><div class="alert alert-secondary"><?= e($label) ?>. Lý do khách: “<?= e($o['ly_do_huy_tra']) ?>”</div><?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-4"><div class="table-responsive"><table class="table table-tp">
      <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-center">SL</th><th class="text-end">Thành tiền</th></tr></thead><tbody>
      <?php foreach ($items as $it): ?><tr>
        <td><div class="d-flex align-items-center gap-3"><img class="thumb-sm" src="<?= e(img($it['anh_sp'])) ?>" alt="">
          <div><?= e($it['ten_sp']) ?><?php if ($it['bien_the']): ?><div class="small text-muted"><?= e($it['bien_the']) ?></div><?php endif; ?>
            <?php if (!$it['ma_sp']): ?><div class="small text-warning">Sản phẩm đã bị xoá khỏi cửa hàng</div><?php endif; ?></div></div></td>
        <td class="text-end"><?= money($it['don_gia']) ?></td><td class="text-center"><?= (int) $it['so_luong'] ?></td><td class="text-end fw-semibold"><?= money($it['don_gia'] * $it['so_luong']) ?></td></tr><?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="3" class="text-end text-muted">Tạm tính</td><td class="text-end"><?= money($o['tam_tinh'] ?: $o['tong_tien']) ?></td></tr>
        <?php if ($o['giam_gia'] > 0): ?><tr><td colspan="3" class="text-end text-muted">Ưu đãi thành viên</td><td class="text-end text-success">−<?= money($o['giam_gia']) ?></td></tr><?php endif; ?>
        <tr><td colspan="3" class="text-end fw-bold">Tổng cộng</td><td class="text-end price"><?= money($o['tong_tien']) ?></td></tr></tfoot>
    </table></div></div>
  </div>
  <div class="col-lg-4">
    <div class="card p-4 mb-3">
      <h6 class="mb-3">Khách hàng</h6>
      <div class="fw-semibold"><?= e($o['ten_khach_hang']) ?></div>
      <div class="small text-muted"><?= e($o['sdt_khach_hang']) ?><br><?= e($o['email_khach_hang']) ?></div>
      <div class="mt-2"><?= nl2br(e($o['dia_chi_giao_hang'])) ?></div>
      <?php if ($o['ghi_chu']): ?><div class="small text-muted mt-2">Ghi chú: <?= e($o['ghi_chu']) ?></div><?php endif; ?>
      <?php if ($customer): ?><div class="mt-2 small">Tài khoản: <?= e($customer['ten']) ?> <?= rank_badge($customer['hang_thanh_vien']) ?></div><?php endif; ?>
    </div>
    <div class="card p-4 mb-3">
      <h6 class="mb-2">Thanh toán</h6>
      <div class="small mb-2"><?= e(payment_label($o['phuong_thuc_thanh_toan'])) ?></div>
      <div class="d-flex justify-content-between align-items-center"><?= $o['da_thanh_toan'] ? '<span class="badge badge-soft bg-success">Đã thanh toán</span>' : '<span class="badge badge-soft bg-warning">Chưa thanh toán</span>' ?>
        <?php if (!in_array($o['trang_thai'], ['da_huy', 'da_tra_hang'], true)): ?>
        <form action="<?= url('actions/admin/order.php') ?>" method="post" class="no-print"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_paid"><input type="hidden" name="order_id" value="<?= $o['ma_dh'] ?>">
          <button class="btn btn-sm btn-outline-primary"><?= $o['da_thanh_toan'] ? 'Đánh dấu chưa thu' : 'Xác nhận đã thu tiền' ?></button></form><?php endif; ?></div>
    </div>
    <?php if ($next && !$req): ?>
    <div class="card p-4 no-print">
      <h6 class="mb-3">Cập nhật trạng thái</h6>
      <form action="<?= url('actions/admin/order.php') ?>" method="post" class="d-grid gap-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="order_id" value="<?= $o['ma_dh'] ?>">
        <select class="form-select" name="new_status"><?php foreach ($next as $n): ?><option value="<?= $n ?>"><?= e(order_status_meta($n)[0]) ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary" data-confirm="Xác nhận cập nhật trạng thái? Huỷ/trả hàng sẽ hoàn sản phẩm về kho.">Cập nhật</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require ROOT_PATH . '/views/admin/footer.php';
