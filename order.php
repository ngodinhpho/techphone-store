<?php
require_once __DIR__ . '/app/bootstrap.php';
$user = require_login();

$order = order_find((int) ($_GET['id'] ?? 0), (int) $user['ma_nd']);
if (!$order) abort(404, 'Không tìm thấy đơn hàng.');
$items = order_items((int) $order['ma_dh']);
$status = $order['trang_thai'];
$cancelled = in_array($status, ['da_huy', 'da_tra_hang'], true);
$pending = in_array($order['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true);

$steps = [['dang_cho', 'Đã đặt hàng', 'fa-receipt'], ['dang_xac_nhan', 'Đã xác nhận', 'fa-clipboard-check'], ['dang_giao', 'Đang giao', 'fa-truck-fast'], ['da_giao', 'Đã giao', 'fa-box-open']];
$reached = array_search($status, array_column($steps, 0), true);
$daysLeft = $status === 'da_giao' ? RETURN_WINDOW_DAYS - (int) floor((time() - strtotime($order['ngay_cap_nhat'])) / 86400) : 0;

$page_title = 'Đơn hàng #' . $order['ma_dh'];
$crumbs = [['Tài khoản', url('account.php')], ['Đơn hàng của tôi', url('account.php?tab=orders')], ['#' . $order['ma_dh'], null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <?php if (!empty($_GET['new'])): ?>
    <div class="card p-4 mb-4 text-center" style="border-color:var(--tp-ok)"><i class="fa-solid fa-circle-check fs-1 mb-2" style="color:var(--tp-ok)"></i>
      <h4 class="mb-1">Đặt hàng thành công!</h4><p class="text-muted mb-0">Mã đơn hàng của bạn là <strong>#<?= (int) $order['ma_dh'] ?></strong>. Chúng tôi đã gửi xác nhận tới <?= e($order['email_khach_hang']) ?>.</p></div>
  <?php endif; ?>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title mb-0">Đơn hàng #<?= (int) $order['ma_dh'] ?> <?= order_status_badge($status) ?></h1>
    <button class="btn btn-outline-secondary no-print" onclick="print()"><i class="fa-solid fa-print me-1"></i>In đơn</button>
  </div>
  <p class="text-muted">Đặt lúc <?= fmt_date($order['ngay_dat_hang']) ?></p>

  <div class="card p-4 mb-4">
    <?php if ($cancelled): ?>
      <div class="d-flex align-items-center gap-3"><i class="fa-solid <?= order_status_meta($status)[2] ?> fs-3 text-<?= $status === 'da_huy' ? 'danger' : 'secondary' ?>"></i>
        <div><strong><?= $status === 'da_huy' ? 'Đơn hàng đã được huỷ' : 'Đơn hàng đã được trả lại' ?></strong><div class="text-muted small">Cập nhật lúc <?= fmt_date($order['ngay_cap_nhat']) ?>. Số lượng sản phẩm đã được hoàn về kho.</div></div></div>
    <?php else: ?>
      <ol class="timeline">
        <?php foreach ($steps as $i => [$key, $label, $icon]): ?>
          <li class="<?= $reached !== false && $i <= $reached ? 'done' : '' ?>"><div class="dot"><i class="fa-solid <?= $icon ?>"></i></div><?= $label ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <?php if ($label = request_status_label($order['trang_thai_yeu_cau'])): ?>
      <div class="alert alert-<?= $pending ? 'warning' : 'secondary' ?> mt-3 mb-0"><i class="fa-solid fa-circle-info me-1"></i><strong><?= e($label) ?>.</strong>
        <?php if ($order['ly_do_huy_tra']): ?> Lý do của bạn: “<?= e($order['ly_do_huy_tra']) ?>”<?php endif; ?></div>
    <?php endif; ?>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card px-4">
        <?php foreach ($items as $it): ?>
          <div class="line-item" style="grid-template-columns:72px 1fr auto">
            <span class="pic" style="width:72px;height:72px"><img src="<?= e(img($it['anh_sp'])) ?>" alt=""></span>
            <div><?php if ($it['ma_sp']): ?><a class="fw-semibold text-body" href="<?= url('product.php?id=' . $it['ma_sp']) ?>"><?= e($it['ten_sp']) ?></a><?php else: ?><span class="fw-semibold"><?= e($it['ten_sp']) ?></span><?php endif; ?>
              <?php if ($it['bien_the']): ?><div class="small text-muted"><?= e($it['bien_the']) ?></div><?php endif; ?>
              <div class="small text-muted">SL: <?= (int) $it['so_luong'] ?> × <?= money($it['don_gia']) ?></div></div>
            <div class="fw-bold"><?= money($it['don_gia'] * $it['so_luong']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card p-4 mb-3">
        <h6 class="mb-3">Thanh toán</h6>
        <div class="row-line d-flex justify-content-between"><span class="text-muted">Tạm tính</span><span><?= money($order['tam_tinh'] ?: $order['tong_tien']) ?></span></div>
        <?php if ($order['giam_gia'] > 0): ?><div class="d-flex justify-content-between"><span class="text-muted">Ưu đãi thành viên</span><span class="text-success">−<?= money($order['giam_gia']) ?></span></div><?php endif; ?>
        <div class="d-flex justify-content-between"><span class="text-muted">Vận chuyển</span><span class="text-success">Miễn phí</span></div>
        <hr class="my-2"><div class="d-flex justify-content-between align-items-center"><strong>Tổng cộng</strong><span class="price fs-5"><?= money($order['tong_tien']) ?></span></div>
        <div class="small text-muted mt-2"><?= e(payment_label($order['phuong_thuc_thanh_toan'])) ?> ·
          <?= $order['da_thanh_toan'] ? '<span class="text-success fw-semibold">Đã thanh toán</span>' : '<span class="text-warning fw-semibold">Chưa thanh toán</span>' ?></div>
        <?php if (!$order['da_thanh_toan'] && $order['phuong_thuc_thanh_toan'] === 'bank_transfer' && !$cancelled): ?>
          <a class="btn btn-primary w-100 mt-3 no-print" href="<?= url('bank-transfer.php?id=' . $order['ma_dh']) ?>">Xem thông tin chuyển khoản</a><?php endif; ?>
      </div>
      <div class="card p-4 mb-3">
        <h6 class="mb-3">Giao tới</h6>
        <div class="fw-semibold"><?= e($order['ten_khach_hang']) ?></div>
        <div class="text-muted small"><?= e($order['sdt_khach_hang']) ?> · <?= e($order['email_khach_hang']) ?></div>
        <div class="mt-1"><?= nl2br(e($order['dia_chi_giao_hang'])) ?></div>
        <?php if ($order['ghi_chu']): ?><div class="small text-muted mt-2">Ghi chú: <?= e($order['ghi_chu']) ?></div><?php endif; ?>
      </div>

      <div class="no-print d-grid gap-2">
        <?php if (in_array($status, ['dang_cho', 'dang_xac_nhan'], true)): ?>
          <form action="<?= url('actions/orders.php') ?>" method="post" data-confirm="Bạn chắc chắn muốn huỷ đơn hàng này?">
            <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="order_id" value="<?= $order['ma_dh'] ?>">
            <button class="btn btn-outline-danger w-100">Huỷ đơn hàng</button></form>
        <?php elseif ($status === 'dang_giao' && !$pending): ?>
          <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#requestModal" data-action="request_cancel" data-title="Yêu cầu huỷ đơn hàng">Yêu cầu huỷ đơn</button>
        <?php elseif ($status === 'da_giao' && !$pending && $daysLeft > 0): ?>
          <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestModal" data-action="request_return" data-title="Yêu cầu trả hàng">Yêu cầu trả hàng <small>(còn <?= $daysLeft ?> ngày)</small></button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="requestModal" tabindex="-1" aria-labelledby="requestTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" style="background:var(--tp-surface)" action="<?= url('actions/orders.php') ?>" method="post">
  <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $order['ma_dh'] ?>"><input type="hidden" name="action" id="reqAction" value="request_cancel">
  <div class="modal-header"><h5 class="modal-title" id="requestTitle">Gửi yêu cầu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
  <div class="modal-body"><label class="form-label" for="reason">Lý do</label><textarea class="form-control" name="reason" id="reason" rows="4" required maxlength="1000" placeholder="Hãy cho chúng tôi biết lý do của bạn…"></textarea></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button class="btn btn-primary">Gửi yêu cầu</button></div>
</form></div></div>
<?php
$extra_scripts = '<script>document.getElementById("requestModal")?.addEventListener("show.bs.modal", e => { const b = e.relatedTarget; document.getElementById("reqAction").value = b.dataset.action; document.getElementById("requestTitle").textContent = b.dataset.title; });</script>';
require ROOT_PATH . '/views/layout/footer.php';
