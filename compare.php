<?php
require_once __DIR__ . '/app/bootstrap.php';

$ids = array_values(array_unique(array_map('intval', (array) ($_GET['ids'] ?? []))));
$items = []; $error = '';
if (count($ids) === 2) {
    foreach ($ids as $id) { if ($p = product_find($id)) $items[] = $p; }
    if (count($items) < 2) { $error = 'Không tìm thấy một trong hai sản phẩm.'; $items = []; }
    elseif ($items[0]['loai'] !== $items[1]['loai']) { $error = 'Chỉ có thể so sánh hai sản phẩm cùng loại (điện thoại với điện thoại, phụ kiện với phụ kiện).'; $items = []; }
} else {
    $error = 'Hãy chọn hai sản phẩm để so sánh từ trang chi tiết sản phẩm.';
}

// Hợp nhất nhóm/thuộc tính thông số của cả hai sản phẩm
$rows = [];
foreach ($items as $i => $p) {
    foreach ($p['specs'] as $group => $attrs) foreach ((array) $attrs as $k => $v) {
        $rows[$group][$k][$i] = is_array($v) ? implode(', ', $v) : (string) $v;
    }
}

$page_title = 'So sánh sản phẩm';
$crumbs = [['So sánh sản phẩm', null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <h1 class="page-title">So sánh sản phẩm</h1>
  <?php if ($error): ?>
    <div class="empty card"><i class="fa-solid fa-code-compare"></i><h5><?= e($error) ?></h5><div><a class="btn btn-primary mt-2" href="<?= url('products.php') ?>">Chọn sản phẩm</a></div></div>
  <?php else: ?>
  <div class="card"><div class="table-responsive"><table class="table compare-table mb-0">
    <thead><tr><th style="width:20%"></th>
      <?php foreach ($items as $p): ?>
        <th class="text-center p-4" style="width:40%">
          <a href="<?= url('product.php?id=' . $p['ma_sp']) ?>"><img src="<?= e(img($p['anh_dai_dien'])) ?>" alt="" style="height:140px;object-fit:contain"></a>
          <div class="fw-bold mt-2"><a class="text-body" href="<?= url('product.php?id=' . $p['ma_sp']) ?>"><?= e($p['ten']) ?></a></div>
          <div class="price"><?= money($p['gia_ban']) ?></div>
          <div class="small text-muted"><?= $p['so_danh_gia'] ? stars((float) $p['xep_hang']) . ' ' . number_format((float) $p['xep_hang'], 1) : 'Chưa có đánh giá' ?></div>
        </th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $group => $attrs): ?>
        <tr><td colspan="3" class="spec-group"><?= e($group) ?></td></tr>
        <?php foreach ($attrs as $k => $vals): $a = $vals[0] ?? '—'; $b = $vals[1] ?? '—'; ?>
          <tr><th class="text-muted fw-semibold"><?= e($k) ?></th>
            <td class="<?= $a !== $b ? 'diff' : '' ?>"><?= e($a) ?></td><td class="<?= $a !== $b ? 'diff' : '' ?>"><?= e($b) ?></td></tr>
        <?php endforeach; endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted py-4">Chưa có thông số chi tiết để so sánh.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div>
  <p class="small text-muted mt-2"><span class="diff px-2 rounded" style="background:color-mix(in srgb,var(--tp-signal) 18%,transparent)">Nền vàng</span> là điểm khác nhau giữa hai sản phẩm.</p>
  <?php endif; ?>
</div>
<?php require ROOT_PATH . '/views/layout/footer.php';
