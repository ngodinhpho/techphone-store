<?php
require_once __DIR__ . '/app/bootstrap.php';
$user = require_login();

$order = order_find((int) ($_GET['id'] ?? 0), (int) $user['ma_nd']);
if (!$order || $order['phuong_thuc_thanh_toan'] !== 'bank_transfer') abort(404, 'Không tìm thấy đơn hàng cần thanh toán.');
if ($order['da_thanh_toan'] || in_array($order['trang_thai'], ['da_huy', 'da_tra_hang'], true)) redirect('order.php?id=' . $order['ma_dh']);

$bank = cfg('bank');
$memo = 'TECHPHONE ' . $order['ma_dh'];

$page_title = 'Chuyển khoản đơn hàng #' . $order['ma_dh'];
$crumbs = [['Đơn hàng #' . $order['ma_dh'], url('order.php?id=' . $order['ma_dh'])], ['Chuyển khoản', null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4" style="max-width:860px">
  <div class="steps"><span><b>1</b>Thông tin giao hàng</span><span class="sep">—</span><span class="on"><b>2</b>Xác nhận & thanh toán</span><span class="sep">—</span><span><b>3</b>Hoàn tất</span></div>
  <h1 class="page-title">Chuyển khoản cho đơn hàng #<?= (int) $order['ma_dh'] ?></h1>
  <div class="row g-4">
    <div class="col-md-5"><div class="card p-3 text-center">
      <img class="img-fluid rounded mx-auto" style="max-height:420px" src="<?= e(url($bank['qr_image'])) ?>" alt="Mã QR chuyển khoản">
      <div class="small text-muted mt-2">Quét mã bằng ứng dụng ngân hàng</div>
    </div></div>
    <div class="col-md-7"><div class="card p-4">
      <h5 class="mb-3">Thông tin chuyển khoản</h5>
      <dl class="row mb-0">
        <dt class="col-5 text-muted fw-semibold">Ngân hàng</dt><dd class="col-7"><?= e($bank['bank_name']) ?></dd>
        <dt class="col-5 text-muted fw-semibold">Số tài khoản</dt><dd class="col-7 fw-bold"><?= e($bank['account_no']) ?></dd>
        <dt class="col-5 text-muted fw-semibold">Chủ tài khoản</dt><dd class="col-7"><?= e($bank['account_name']) ?></dd>
        <dt class="col-5 text-muted fw-semibold">Số tiền</dt><dd class="col-7 price"><?= money($order['tong_tien']) ?></dd>
        <dt class="col-5 text-muted fw-semibold">Nội dung CK</dt><dd class="col-7 fw-bold text-primary"><?= e($memo) ?></dd>
      </dl>
      <div class="alert alert-info mt-3 mb-0 small"><i class="fa-solid fa-circle-info me-1"></i>Vui lòng nhập <strong>đúng nội dung</strong> để chúng tôi đối soát nhanh. Đơn hàng sẽ được xử lý ngay khi nhận được tiền.</div>
      <div class="d-flex gap-2 mt-4"><a class="btn btn-primary flex-fill" href="<?= url('order.php?id=' . $order['ma_dh']) ?>">Tôi đã chuyển khoản</a><a class="btn btn-outline-secondary" href="<?= url('index.php') ?>">Về trang chủ</a></div>
    </div></div>
  </div>
</div>
<?php require ROOT_PATH . '/views/layout/footer.php';
