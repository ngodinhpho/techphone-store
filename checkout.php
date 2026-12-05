<?php
require_once __DIR__ . '/app/bootstrap.php';
$user = require_login('Vui lòng đăng nhập để thanh toán.');

$mode = ($_GET['mode'] ?? '') === 'buynow' ? 'buy_now' : 'cart';
$lines = cart_lines($mode);
if (!$lines) { flash('warning', $mode === 'buy_now' ? 'Phiên "Mua ngay" đã hết hạn, vui lòng chọn lại sản phẩm.' : 'Giỏ hàng của bạn đang trống.'); redirect($mode === 'buy_now' ? 'index.php' : 'cart.php'); }
if ($errs = cart_stock_errors($lines)) { flash('danger', implode(' ', $errs)); redirect('cart.php'); }

$totals = cart_totals($lines, $user);
$addresses = db_all('SELECT * FROM dia_chi WHERE ma_nd = ? ORDER BY mac_dinh DESC, ma_dc DESC', [$user['ma_nd']]);
$def = $addresses[0] ?? null;

$val = fn($k, $fallback) => old($k, $fallback);
$payment = old('payment_method', 'cod');

$page_title = 'Thanh toán';
$crumbs = [['Giỏ hàng', url('cart.php')], ['Thanh toán', null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <div class="steps"><span class="on"><b>1</b>Thông tin giao hàng</span><span class="sep">—</span><span><b>2</b>Xác nhận & thanh toán</span><span class="sep">—</span><span><b>3</b>Hoàn tất</span></div>
  <h1 class="page-title">Thanh toán</h1>

  <form action="<?= url('actions/checkout.php') ?>" method="post" class="row g-4" id="checkoutForm" novalidate>
    <?= csrf_field() ?><input type="hidden" name="mode" value="<?= $mode === 'buy_now' ? 'buynow' : 'cart' ?>">
    <div class="col-lg-7">
      <div class="card p-4 mb-4">
        <h5 class="mb-3">Thông tin người nhận</h5>
        <?php if ($addresses): ?>
          <div class="mb-3"><label class="form-label" for="savedAddr">Chọn từ sổ địa chỉ</label>
            <select class="form-select" id="savedAddr">
              <option value="">— Nhập địa chỉ mới —</option>
              <?php foreach ($addresses as $a): ?>
                <option value="<?= $a['ma_dc'] ?>" data-name="<?= e($a['ten_nguoi_nhan']) ?>" data-phone="<?= e($a['so_dien_thoai']) ?>" data-address="<?= e($a['dia_chi']) ?>"><?= e($a['ten_nguoi_nhan'] . ' · ' . str_limit($a['dia_chi'], 50)) ?><?= $a['mac_dinh'] ? ' (mặc định)' : '' ?></option>
              <?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label" for="name">Họ và tên</label><input class="form-control" id="name" name="name" required maxlength="100" value="<?= e($val('name', $def['ten_nguoi_nhan'] ?? $user['ten'])) ?>"></div>
          <div class="col-md-6"><label class="form-label" for="phone">Số điện thoại</label><input class="form-control" id="phone" name="phone" type="tel" required inputmode="tel" value="<?= e($val('phone', $def['so_dien_thoai'] ?? $user['so_dien_thoai'] ?? '')) ?>"></div>
          <div class="col-12"><label class="form-label" for="email">Email nhận thông báo đơn hàng</label><input class="form-control" id="email" name="email" type="email" required value="<?= e($val('email', $user['email'])) ?>"></div>
          <div class="col-12"><label class="form-label" for="address">Địa chỉ giao hàng</label><textarea class="form-control" id="address" name="address" rows="2" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"><?= e($val('address', $def['dia_chi'] ?? '')) ?></textarea></div>
          <div class="col-12"><label class="form-label" for="notes">Ghi chú (tuỳ chọn)</label><textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"><?= e($val('notes', '')) ?></textarea></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="save_address" name="save_address" value="1" checked><label class="form-check-label" for="save_address">Lưu địa chỉ này vào sổ địa chỉ</label></div></div>
        </div>
      </div>

      <div class="card p-4">
        <h5 class="mb-3">Phương thức thanh toán</h5>
        <div class="d-grid gap-2">
          <label class="pay-option"><input class="form-check-input mt-0" type="radio" name="payment_method" value="cod" <?= $payment !== 'bank_transfer' ? 'checked' : '' ?>><i class="fa-solid fa-money-bill-wave"></i><div><strong>Thanh toán khi nhận hàng (COD)</strong><div class="small text-muted">Kiểm tra hàng rồi mới thanh toán cho nhân viên giao hàng.</div></div></label>
          <label class="pay-option"><input class="form-check-input mt-0" type="radio" name="payment_method" value="bank_transfer" <?= $payment === 'bank_transfer' ? 'checked' : '' ?>><i class="fa-solid fa-building-columns"></i><div><strong>Chuyển khoản ngân hàng</strong><div class="small text-muted">Quét mã QR ở bước tiếp theo. Đơn được xử lý sau khi nhận được tiền.</div></div></label>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card p-4 summary">
        <h5 class="mb-3">Đơn hàng (<?= array_sum(array_column($lines, 'qty')) ?> sản phẩm)</h5>
        <?php foreach ($lines as $l): ?>
          <div class="d-flex gap-3 mb-3">
            <img src="<?= e(img($l['product']['anh_dai_dien'])) ?>" alt="" width="56" height="56" style="object-fit:contain;background:#fff;border:1px solid var(--tp-line);border-radius:8px;padding:4px">
            <div class="flex-fill small"><div class="fw-semibold"><?= e($l['product']['ten']) ?></div>
              <?php if ($l['label']): ?><div class="text-muted"><?= e($l['label']) ?></div><?php endif; ?>
              <div class="text-muted">SL: <?= $l['qty'] ?> × <?= money($l['unit_price']) ?></div></div>
            <div class="fw-semibold small"><?= money($l['subtotal']) ?></div>
          </div>
        <?php endforeach; ?>
        <hr>
        <div class="row-line"><span class="text-muted">Tạm tính</span><span><?= money($totals['subtotal']) ?></span></div>
        <?php if ($totals['percent'] > 0): ?><div class="row-line"><span class="text-muted">Ưu đãi thành viên (<?= $totals['percent'] ?>%)</span><span class="text-success">−<?= money($totals['discount']) ?></span></div><?php endif; ?>
        <div class="row-line"><span class="text-muted">Phí vận chuyển</span><span class="text-success">Miễn phí</span></div>
        <hr><div class="row-line align-items-center"><strong>Tổng thanh toán</strong><span class="total"><?= money($totals['total']) ?></span></div>
        <button class="btn btn-primary btn-lg w-100 mt-3" type="submit">Đặt hàng</button>
        <p class="small text-muted text-center mt-3 mb-0">Bằng việc đặt hàng, bạn đồng ý với <a href="<?= url('policy.php?page=terms') ?>">Điều khoản dịch vụ</a>.</p>
      </div>
    </div>
  </form>
</div>
<?php
$extra_scripts = '<script>
document.getElementById("savedAddr")?.addEventListener("change", e => {
  const o = e.target.selectedOptions[0]; if (!o.value) return;
  document.getElementById("name").value = o.dataset.name; document.getElementById("phone").value = o.dataset.phone; document.getElementById("address").value = o.dataset.address;
});
</script>';
require ROOT_PATH . '/views/layout/footer.php';
