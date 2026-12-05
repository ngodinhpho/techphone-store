<?php
/** Thẻ sản phẩm. Biến: $p (hàng từ products_query / products_simple) */
$soldOut = (int) $p['ton_kho'] <= 0;
?>
<article class="p-card">
  <div class="p-badges">
    <?php if ($soldOut): ?><span class="p-badge out">Hết hàng</span>
    <?php elseif (!empty($p['la_flash_sale'])): ?><span class="p-badge flash"><i class="fa-solid fa-bolt"></i><span class="d-none d-sm-inline ms-1">Flash sale</span></span><?php endif; ?>
    <?php if (empty($p['la_hang_moi'])): ?><span class="p-badge used">Máy cũ</span><?php endif; ?>
  </div>
  <?php if ($p['discount'] > 0 && !$soldOut): ?><span class="p-badge" style="position:absolute;top:.7rem;right:.7rem;z-index:2">-<?= $p['discount'] ?>%</span><?php endif; ?>
  <a class="thumb stretched" href="<?= url('product.php?id=' . $p['ma_sp']) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(img($p['anh_dai_dien'])) ?>" alt="" loading="lazy">
  </a>
  <div class="body">
    <?php if (!empty($p['ten_dm'])): ?><small class="text-muted"><?= e($p['ten_dm']) ?></small><?php endif; ?>
    <a class="title stretched" href="<?= url('product.php?id=' . $p['ma_sp']) ?>"><?= e($p['ten']) ?></a>
    <div>
      <span class="price"><?= money($p['gia_ban']) ?></span>
      <?php if ($p['discount'] > 0): ?><span class="price-old"><?= money($p['gia_goc']) ?></span><?php endif; ?>
    </div>
    <div class="small text-muted d-flex align-items-center gap-2">
      <?php if ((int) $p['so_danh_gia'] > 0): ?>
        <?= stars((float) $p['xep_hang']) ?> <span><?= number_format((float) $p['xep_hang'], 1) ?> (<?= (int) $p['so_danh_gia'] ?>)</span>
      <?php else: ?><span>Chưa có đánh giá</span><?php endif; ?>
    </div>
    <div class="actions">
      <?php if ($soldOut): ?>
        <button class="btn btn-outline-secondary btn-sm w-100" disabled>Tạm hết hàng</button>
      <?php else: ?>
        <form class="w-100 js-add-cart" action="<?= url('actions/cart.php') ?>" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $p['ma_sp'] ?>"><input type="hidden" name="qty" value="1">
          <button class="btn btn-primary btn-sm w-100"><i class="fa-solid fa-cart-plus me-1"></i>Thêm vào giỏ</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</article>
