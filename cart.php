<?php
require_once __DIR__ . '/app/bootstrap.php';

$user = current_user();
$lines = cart_lines('cart');
$totals = cart_totals($lines, $user);
$stockErrors = cart_stock_errors($lines);

$suggest = [];
if ($lines) {
    $cats = array_values(array_unique(array_filter(array_map(fn($l) => $l['product']['ma_dm'], $lines))));
    $inCart = array_values(array_unique(array_map(fn($l) => (int) $l['product']['ma_sp'], $lines)));
    if ($cats) {
        $suggest = products_simple('sp.ma_dm IN (' . db_in($cats) . ') AND sp.ma_sp NOT IN (' . db_in($inCart) . ') AND sp.ton_kho > 0', array_merge($cats, $inCart), 'RAND()', 4);
    }
}

$page_title = 'Giỏ hàng';
$crumbs = [['Giỏ hàng', null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <h1 class="page-title">Giỏ hàng <?php if ($lines): ?><small class="text-muted fs-6 fw-normal">(<?= cart_count() ?> sản phẩm)</small><?php endif; ?></h1>

  <?php if (!$lines): ?>
    <div class="empty card"><i class="fa-solid fa-bag-shopping"></i><h5>Giỏ hàng của bạn đang trống</h5><p>Khám phá các sản phẩm mới và thêm vào giỏ nhé.</p>
      <div><a class="btn btn-primary" href="<?= url('products.php') ?>">Tiếp tục mua sắm</a></div></div>
  <?php else: ?>
  <?php foreach ($stockErrors as $msg): ?><div class="alert alert-warning py-2"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($msg) ?> Vui lòng giảm số lượng hoặc xoá khỏi giỏ.</div><?php endforeach; ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card px-4">
        <?php foreach ($lines as $l): $p = $l['product']; ?>
          <div class="line-item">
            <a class="pic" href="<?= url('product.php?id=' . $p['ma_sp']) ?>"><img src="<?= e(img($p['anh_dai_dien'])) ?>" alt=""></a>
            <div>
              <a class="fw-semibold text-body" href="<?= url('product.php?id=' . $p['ma_sp']) ?>"><?= e($p['ten']) ?></a>
              <?php if ($l['label']): ?><div class="small text-muted">Phiên bản: <?= e($l['label']) ?></div><?php endif; ?>
              <div class="price mt-1"><?= money($l['unit_price']) ?></div>
              <?php if ($l['qty'] > $l['stock']): ?><div class="small text-sale">Chỉ còn <?= $l['stock'] ?> sản phẩm</div><?php endif; ?>
            </div>
            <div class="line-end text-end">
              <form action="<?= url('actions/cart.php') ?>" method="post" class="d-inline-flex align-items-center gap-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
                <div class="qty sm"><button type="button" data-step="-1" aria-label="Giảm">−</button>
                  <input type="number" name="qty" value="<?= $l['qty'] ?>" min="1" max="<?= max(1, $l['stock']) ?>" onchange="this.form.submit()" aria-label="Số lượng">
                  <button type="button" data-step="1" aria-label="Tăng">+</button></div>
              </form>
              <div class="fw-bold mt-1"><?= money($l['subtotal']) ?></div>
              <form action="<?= url('actions/cart.php') ?>" method="post" class="d-inline">
                <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
                <button class="btn btn-link btn-sm text-danger p-0"><i class="fa-regular fa-trash-can me-1"></i>Xoá</button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="d-flex justify-content-between mt-3">
        <a href="<?= url('products.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Tiếp tục mua sắm</a>
        <form action="<?= url('actions/cart.php') ?>" method="post" data-confirm="Xoá toàn bộ sản phẩm trong giỏ hàng?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-link text-danger p-0">Làm trống giỏ hàng</button></form>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card p-4 summary">
        <h5 class="mb-3">Tóm tắt đơn hàng</h5>
        <div class="row-line"><span class="text-muted">Tạm tính</span><span><?= money($totals['subtotal']) ?></span></div>
        <?php if ($totals['percent'] > 0): ?><div class="row-line"><span class="text-muted">Ưu đãi hạng thành viên (<?= $totals['percent'] ?>%)</span><span class="text-success">−<?= money($totals['discount']) ?></span></div><?php endif; ?>
        <div class="row-line"><span class="text-muted">Phí vận chuyển</span><span class="text-success">Miễn phí</span></div>
        <hr><div class="row-line align-items-center"><strong>Tổng cộng</strong><span class="total"><?= money($totals['total']) ?></span></div>
        <?php if ($stockErrors): ?><button class="btn btn-primary btn-lg w-100 mt-3" disabled>Thanh toán</button>
        <?php else: ?><a class="btn btn-primary btn-lg w-100 mt-3" href="<?= url('checkout.php') ?>">Thanh toán</a><?php endif; ?>
        <?php if (!$user): ?><p class="small text-muted mt-3 mb-0 text-center">Bạn sẽ được yêu cầu đăng nhập ở bước tiếp theo.</p><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($suggest): ?>
  <section class="mt-5"><div class="section-head"><h2>Có thể bạn cũng thích</h2></div>
    <div class="row g-3 row-cols-2 row-cols-lg-4"><?php foreach ($suggest as $p): ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php endforeach; ?></div>
  </section>
  <?php endif; endif; ?>
</div>
<?php require ROOT_PATH . '/views/layout/footer.php';
