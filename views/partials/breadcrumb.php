<?php /** Biến: $crumbs = [['Tên','url'|null], ...] */ ?>
<div class="container crumbs"><nav aria-label="breadcrumb"><ol class="breadcrumb">
  <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Trang chủ</a></li>
  <?php foreach ($crumbs as [$label, $href]): ?>
    <?php if ($href): ?><li class="breadcrumb-item"><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
    <?php else: ?><li class="breadcrumb-item active" aria-current="page"><?= e(str_limit($label, 60)) ?></li><?php endif; ?>
  <?php endforeach; ?>
</ol></nav></div>
