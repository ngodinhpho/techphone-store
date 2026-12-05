<?php
require_once __DIR__ . '/app/bootstrap.php';

$p = product_find((int) ($_GET['id'] ?? 0));
if (!$p) abort(404, 'Sản phẩm không tồn tại hoặc đã bị xoá.');

$user = current_user();
$soldOut = (int) $p['ton_kho'] <= 0;
$variants = $p['variants'];
$colors = array_values(array_unique(array_filter(array_column($variants, 'color'))));
$storages = array_values(array_unique(array_filter(array_column($variants, 'storage'))));
$first = $variants[0] ?? null;
$minPrice = $variants ? min(array_filter(array_column($variants, 'price')) ?: [(float) $p['gia_ban']]) : (float) $p['gia_ban'];
$displayPrice = $first && $first['price'] > 0 ? $first['price'] : (float) $p['gia_ban'];

$reviews = db_all('SELECT d.*, u.ten AS ten_nd FROM danh_gia d JOIN nguoi_dung u ON u.ma_nd = d.ma_nd WHERE d.ma_sp = ? ORDER BY d.ngay_tao DESC', [$p['ma_sp']]);
$replies = [];
if ($reviews) {
    $ids = array_column($reviews, 'ma_dg');
    foreach (db_all('SELECT r.*, u.ten AS ten_nd FROM phan_hoi_danh_gia r JOIN nguoi_dung u ON u.ma_nd = r.ma_nd WHERE r.ma_dg IN (' . db_in($ids) . ') ORDER BY r.ngay_tao', $ids) as $r) {
        $replies[$r['ma_dg']][] = $r;
    }
}
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) $dist[(int) $r['diem_xep_hang']]++;
$related = products_related($p, 4);

$page_title = $p['ten'];
$page_desc = str_limit($p['mo_ta'], 155);
$active = $p['loai'] === 'phu_kien' ? 'accessory' : 'phone';
$crumbs = [
    [$p['loai'] === 'phu_kien' ? 'Phụ kiện' : 'Điện thoại', url('products.php?type=' . ($p['loai'] === 'phu_kien' ? 'accessory' : 'phone'))],
];
if ($p['ma_dm']) $crumbs[] = [$p['ten_dm'], url('products.php?category[]=' . $p['ma_dm'])];
$crumbs[] = [$p['ten'], null];

require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="gallery-main"><img id="mainImage" src="<?= e(img($p['images'][0] ?? '')) ?>" alt="<?= e($p['ten']) ?>"></div>
      <?php if (count($p['images']) > 1): ?>
      <div class="gallery-thumbs">
        <?php foreach ($p['images'] as $i => $src): ?>
          <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(img($src)) ?>" aria-label="Xem ảnh <?= $i + 1 ?>"><img src="<?= e(img($src)) ?>" alt="" loading="lazy"></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-6">
      <div class="buy-box">
        <div class="d-flex flex-wrap gap-2 mb-2">
          <?php if ($p['la_flash_sale']): ?><span class="p-badge flash"><i class="fa-solid fa-bolt me-1"></i>Flash sale</span><?php endif; ?>
          <?php if (!$p['la_hang_moi']): ?><span class="p-badge used">Máy cũ</span><?php endif; ?>
          <span class="badge badge-soft bg-<?= $soldOut ? 'danger' : 'success' ?>"><?= $soldOut ? 'Hết hàng' : 'Còn ' . (int) $p['ton_kho'] . ' sản phẩm' ?></span>
        </div>
        <h1 class="h2 mb-2"><?= e($p['ten']) ?></h1>
        <div class="d-flex align-items-center gap-2 mb-3 small">
          <?php if ($p['so_danh_gia'] > 0): ?>
            <?= stars((float) $p['xep_hang']) ?><a href="#reviews" class="text-muted"><?= number_format((float) $p['xep_hang'], 1) ?> · <?= (int) $p['so_danh_gia'] ?> đánh giá</a>
          <?php else: ?><a href="#reviews" class="text-muted">Chưa có đánh giá — hãy là người đầu tiên</a><?php endif; ?>
        </div>

        <div class="mb-3">
          <span class="price price-lg" id="priceNow"><?= money($displayPrice) ?></span>
          <?php if ($p['discount'] > 0): ?>
            <span class="price-old fs-6" id="priceOld"><?= money($p['gia_goc']) ?></span>
            <span class="badge badge-soft bg-danger ms-1">-<?= $p['discount'] ?>%</span>
          <?php endif; ?>
        </div>
        <p class="text-muted"><?= e($p['mo_ta']) ?></p>

        <form action="<?= url('actions/cart.php') ?>" method="post" class="js-add-cart">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int) $p['ma_sp'] ?>">

          <?php if ($colors): ?>
            <div class="mb-3"><div class="form-label">Màu sắc</div><div class="chip-group">
              <?php foreach ($colors as $i => $c): ?>
                <input type="radio" name="color" value="<?= e($c) ?>" id="color<?= $i ?>" <?= $first && $first['color'] === $c ? 'checked' : '' ?> required><label for="color<?= $i ?>"><?= e($c) ?></label>
              <?php endforeach; ?></div></div>
          <?php endif; ?>
          <?php if ($storages): ?>
            <div class="mb-3"><div class="form-label">Dung lượng</div><div class="chip-group">
              <?php foreach ($storages as $i => $s): ?>
                <input type="radio" name="storage" value="<?= e($s) ?>" id="storage<?= $i ?>" <?= $first && $first['storage'] === $s ? 'checked' : '' ?> required><label for="storage<?= $i ?>"><?= e($s) ?></label>
              <?php endforeach; ?></div></div>
          <?php endif; ?>
          <?php if ($variants): ?><script type="application/json" id="variantData"><?= json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif; ?>

          <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
            <div class="qty"><button type="button" data-step="-1" aria-label="Giảm">−</button>
              <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int) $p['ton_kho']) ?>" aria-label="Số lượng" <?= $soldOut ? 'disabled' : '' ?>>
              <button type="button" data-step="1" aria-label="Tăng">+</button></div>
            <button class="btn btn-outline-primary btn-lg flex-fill" <?= $soldOut ? 'disabled' : '' ?>><i class="fa-solid fa-cart-plus me-1"></i>Thêm vào giỏ</button>
            <button class="btn btn-primary btn-lg flex-fill" type="submit" data-buy-now <?= $soldOut ? 'disabled' : '' ?>>Mua ngay</button>
          </div>
        </form>

        <button class="btn btn-link px-0 mt-3" data-bs-toggle="modal" data-bs-target="#compareModal"><i class="fa-solid fa-code-compare me-1"></i>So sánh với sản phẩm khác</button>
        <ul class="perk-list">
          <li><i class="fa-solid fa-shield-halved"></i>Hàng chính hãng, bảo hành đầy đủ</li>
          <li><i class="fa-solid fa-truck-fast"></i>Giao hàng toàn quốc, kiểm tra khi nhận</li>
          <li><i class="fa-solid fa-rotate-left"></i>Đổi trả trong <?= RETURN_WINDOW_DAYS ?> ngày nếu lỗi nhà sản xuất</li>
          <?php if ($user && ($pct = rank_discount_percent($user['hang_thanh_vien']))): ?><li><i class="fa-solid fa-medal"></i>Ưu đãi thành viên: giảm thêm <?= $pct ?>% khi thanh toán</li><?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="card mt-5">
    <ul class="nav nav-tabs-tp px-3 pt-2" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabSpecs" type="button" role="tab">Thông số kỹ thuật</button></li>
      <?php if (trim((string) $p['noi_dung_bai_viet']) !== ''): ?><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabArticle" type="button" role="tab">Bài viết đánh giá</button></li><?php endif; ?>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReviews" type="button" role="tab" id="reviews">Đánh giá (<?= count($reviews) ?>)</button></li>
    </ul>
    <div class="tab-content p-4">
      <div class="tab-pane fade show active" id="tabSpecs" role="tabpanel">
        <?php if (!$p['specs']): ?><p class="text-muted mb-0">Chưa có thông số chi tiết.</p><?php else: ?>
        <div class="table-responsive"><table class="table spec-table mb-0"><tbody>
          <?php foreach ($p['specs'] as $group => $items): ?>
            <tr><td colspan="2" class="spec-group"><?= e($group) ?></td></tr>
            <?php foreach ((array) $items as $k => $v): ?><tr><th><?= e($k) ?></th><td><?= e(is_array($v) ? implode(', ', $v) : $v) ?></td></tr><?php endforeach; ?>
          <?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
      </div>
      <?php if (trim((string) $p['noi_dung_bai_viet']) !== ''): ?>
      <div class="tab-pane fade article-body" id="tabArticle" role="tabpanel"><?= sanitize_html($p['noi_dung_bai_viet']) ?></div>
      <?php endif; ?>

      <div class="tab-pane fade" id="tabReviews" role="tabpanel">
        <div class="row g-4">
          <div class="col-lg-4">
            <div class="text-center mb-3"><div class="display-5 fw-bold"><?= number_format((float) $p['xep_hang'], 1) ?></div><?= stars((float) $p['xep_hang']) ?><div class="small text-muted mt-1"><?= count($reviews) ?> đánh giá</div></div>
            <?php for ($s = 5; $s >= 1; $s--): $pct = $reviews ? round($dist[$s] / count($reviews) * 100) : 0; ?>
              <div class="d-flex align-items-center gap-2 small mb-1"><span style="width:2.2em"><?= $s ?> <i class="fa-solid fa-star" style="color:#f5a524"></i></span>
                <div class="rank-progress flex-fill"><div style="width:<?= $pct ?>%"></div></div><span class="text-muted" style="width:2.2em;text-align:right"><?= $dist[$s] ?></span></div>
            <?php endfor; ?>
            <hr>
            <?php if ($user): ?>
              <form action="<?= url('actions/review.php') ?>" method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $p['ma_sp'] ?>">
                <div class="form-label">Đánh giá của bạn</div>
                <div class="rating-input mb-2">
                  <?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" name="rating" value="<?= $s ?>" id="star<?= $s ?>" required><label for="star<?= $s ?>" title="<?= $s ?> sao"><i class="fa-solid fa-star"></i></label><?php endfor; ?>
                </div>
                <textarea class="form-control mb-2" name="comment" rows="3" minlength="5" maxlength="1000" placeholder="Chia sẻ trải nghiệm của bạn…" required></textarea>
                <button class="btn btn-primary w-100">Gửi đánh giá</button>
              </form>
            <?php else: ?>
              <div class="text-center"><a class="btn btn-outline-primary" href="<?= url('login.php') ?>">Đăng nhập để đánh giá</a></div>
            <?php endif; ?>
          </div>
          <div class="col-lg-8">
            <?php if (!$reviews): ?><div class="empty"><i class="fa-regular fa-comments"></i><h5>Chưa có đánh giá</h5><p class="mb-0">Hãy là người đầu tiên chia sẻ cảm nhận về sản phẩm này.</p></div><?php endif; ?>
            <?php foreach ($reviews as $r): ?>
              <div class="review">
                <div class="d-flex gap-3">
                  <span class="avatar"><?= e(mb_strtoupper(mb_substr($r['ten_nd'], 0, 1))) ?></span>
                  <div class="flex-fill">
                    <div class="d-flex flex-wrap justify-content-between"><strong><?= e($r['ten_nd']) ?></strong><small class="text-muted"><?= fmt_date($r['ngay_tao']) ?></small></div>
                    <?= stars((float) $r['diem_xep_hang']) ?>
                    <p class="mb-1 mt-1"><?= nl2br(e($r['binh_luan'])) ?></p>
                    <?php foreach ($replies[$r['ma_dg']] ?? [] as $rp): ?>
                      <div class="reply"><strong><i class="fa-solid fa-store me-1 text-primary"></i>Phản hồi từ cửa hàng</strong><br><?= nl2br(e($rp['noi_dung_phan_hoi'])) ?></div>
                    <?php endforeach; ?>
                    <?php if ($user && ($user['vai_tro'] === 'admin' || (int) $user['ma_nd'] === (int) $r['ma_nd'])): ?>
                      <div class="d-flex gap-2 mt-2">
                        <?php if ($user['vai_tro'] === 'admin'): ?>
                          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#reply<?= $r['ma_dg'] ?>">Trả lời</button><?php endif; ?>
                        <form action="<?= url('actions/review.php') ?>" method="post" data-confirm="Xoá đánh giá này?">
                          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="review_id" value="<?= $r['ma_dg'] ?>"><input type="hidden" name="product_id" value="<?= $p['ma_sp'] ?>">
                          <button class="btn btn-sm btn-outline-danger">Xoá</button></form>
                      </div>
                      <?php if ($user['vai_tro'] === 'admin'): ?>
                      <form class="collapse mt-2" id="reply<?= $r['ma_dg'] ?>" action="<?= url('actions/review.php') ?>" method="post">
                        <?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="review_id" value="<?= $r['ma_dg'] ?>"><input type="hidden" name="product_id" value="<?= $p['ma_sp'] ?>">
                        <div class="input-group"><input class="form-control" name="reply" placeholder="Nội dung phản hồi…" required maxlength="1000"><button class="btn btn-primary">Gửi</button></div>
                      </form><?php endif; ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($related): ?>
  <section class="mt-5">
    <div class="section-head"><h2>Sản phẩm liên quan</h2></div>
    <div class="row g-3 row-cols-2 row-cols-lg-4">
      <?php foreach ($related as $p2): $p_backup = $p; $p = $p2; ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php $p = $p_backup; endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>

<!-- Modal chọn sản phẩm để so sánh -->
<div class="modal fade" id="compareModal" tabindex="-1" aria-labelledby="compareTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content" style="background:var(--tp-surface)">
    <div class="modal-header"><h5 class="modal-title" id="compareTitle">Chọn sản phẩm để so sánh</h5><button class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
      <input class="form-control mb-3" id="compareSearch" type="search" placeholder="Tìm theo tên sản phẩm…" autocomplete="off">
      <div id="compareResults" class="list-group list-group-flush"></div>
    </div>
  </div></div>
</div>
<?php
$extra_scripts = '<script>
(() => {
  const input = document.getElementById("compareSearch"), box = document.getElementById("compareResults");
  const pid = ' . (int) $p['ma_sp'] . ', base = document.body.dataset.base;
  let timer;
  const render = items => {
    box.innerHTML = items.length ? "" : "<div class=\"text-muted text-center py-4\">Không tìm thấy sản phẩm cùng loại.</div>";
    items.forEach(it => {
      const a = document.createElement("a");
      a.className = "list-group-item list-group-item-action d-flex align-items-center gap-3";
      a.style.background = "transparent";
      a.href = base + "/compare.php?ids[]=" + pid + "&ids[]=" + it.id;
      a.innerHTML = "<img width=48 height=48 style=\"object-fit:contain\" alt=\"\"><div class=\"flex-fill\"><div class=\"fw-semibold\"></div><small class=\"price\"></small></div>";
      a.querySelector("img").src = it.image; a.querySelector(".fw-semibold").textContent = it.name; a.querySelector(".price").textContent = it.price;
      box.appendChild(a);
    });
  };
  const load = () => fetch(base + "/api/compare-search.php?id=" + pid + "&q=" + encodeURIComponent(input.value)).then(r => r.json()).then(render);
  input.addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(load, 250); });
  document.getElementById("compareModal").addEventListener("shown.bs.modal", () => { input.focus(); load(); });
  if (location.hash === "#reviews") bootstrap.Tab.getOrCreateInstance(document.getElementById("reviews")).show();
})();
</script>';
require ROOT_PATH . '/views/layout/footer.php';
