<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$f = [
    'q'     => trim((string) ($_GET['q'] ?? '')),
    'type'  => in_array($_GET['type'] ?? '', ['phone', 'accessory'], true) ? $_GET['type'] : '',
    'stock' => in_array($_GET['stock'] ?? '', ['low', 'out'], true) ? $_GET['stock'] : '',
    'category' => (int) ($_GET['category'] ?? 0),
];
$where = ['1=1']; $params = [];
if ($f['q'] !== '') { $where[] = 'sp.ten LIKE ?'; $params[] = '%' . $f['q'] . '%'; }
if ($f['type'] === 'phone') $where[] = "dm.loai = 'dien_thoai'";
if ($f['type'] === 'accessory') $where[] = "dm.loai = 'phu_kien'";
if ($f['category']) { $where[] = 'sp.ma_dm = ?'; $params[] = $f['category']; }
if ($f['stock'] === 'out') $where[] = 'sp.ton_kho = 0';
if ($f['stock'] === 'low') $where[] = 'sp.ton_kho BETWEEN 1 AND 5';
$from = ' FROM san_pham sp LEFT JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE ' . implode(' AND ', $where);

$pager = paginate((int) db_val('SELECT COUNT(*)' . $from, $params), cfg('shop.admin_per_page'), (int) ($_GET['page'] ?? 1));
$rows = db_all('SELECT sp.ma_sp, sp.ten, sp.gia_ban, sp.gia_goc, sp.ton_kho, sp.xep_hang, sp.so_danh_gia, sp.anh_dai_dien, sp.la_flash_sale, sp.la_hang_moi, dm.ten AS ten_dm'
    . $from . ' ORDER BY sp.ma_sp DESC LIMIT ? OFFSET ?', array_merge($params, [$pager['per_page'], $pager['offset']]));

$page_title = 'Sản phẩm';
$admin_active = 'products';
require ROOT_PATH . '/views/admin/header.php';
?>
<div class="toolbar">
  <form class="d-flex flex-wrap gap-2" method="get">
    <input class="form-control" style="width:230px" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm theo tên sản phẩm…">
    <select class="form-select w-auto" name="category" onchange="this.form.submit()">
      <option value="0">Tất cả danh mục</option>
      <?php foreach (categories_all() as $c): ?><option value="<?= $c['ma_dm'] ?>" <?= $f['category'] === (int) $c['ma_dm'] ? 'selected' : '' ?>><?= e($c['ten']) ?></option><?php endforeach; ?>
    </select>
    <select class="form-select w-auto" name="type" onchange="this.form.submit()">
      <option value="">Điện thoại & phụ kiện</option><option value="phone" <?= $f['type'] === 'phone' ? 'selected' : '' ?>>Điện thoại</option><option value="accessory" <?= $f['type'] === 'accessory' ? 'selected' : '' ?>>Phụ kiện</option>
    </select>
    <select class="form-select w-auto" name="stock" onchange="this.form.submit()">
      <option value="">Mọi tồn kho</option><option value="low" <?= $f['stock'] === 'low' ? 'selected' : '' ?>>Sắp hết (≤ 5)</option><option value="out" <?= $f['stock'] === 'out' ? 'selected' : '' ?>>Hết hàng</option>
    </select>
    <button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
  </form>
  <a class="btn btn-primary" href="<?= url('admin/product-form.php') ?>"><i class="fa-solid fa-plus me-1"></i>Thêm sản phẩm</a>
</div>

<div class="card"><div class="table-responsive"><table class="table table-tp">
  <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá bán</th><th>Tồn kho</th><th>Đánh giá</th><th class="text-end">Thao tác</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
    <tr>
      <td><div class="d-flex align-items-center gap-3"><img class="thumb-sm" src="<?= e(img($p['anh_dai_dien'])) ?>" alt="">
        <div><a class="fw-semibold text-body" href="<?= url('admin/product-form.php?id=' . $p['ma_sp']) ?>"><?= e(str_limit($p['ten'], 52)) ?></a>
          <div class="small text-muted">#<?= $p['ma_sp'] ?>
            <?php if ($p['la_flash_sale']): ?><span class="badge badge-soft bg-warning ms-1">Flash sale</span><?php endif; ?>
            <?php if (!$p['la_hang_moi']): ?><span class="badge badge-soft bg-secondary ms-1">Máy cũ</span><?php endif; ?></div></div></div></td>
      <td><?= e($p['ten_dm'] ?? '—') ?></td>
      <td><span class="fw-semibold"><?= money($p['gia_ban']) ?></span><?php if ($p['gia_goc'] > $p['gia_ban']): ?><div class="small text-muted text-decoration-line-through"><?= money($p['gia_goc']) ?></div><?php endif; ?></td>
      <td><input class="form-control form-control-sm stock-input js-stock" type="number" min="0" value="<?= (int) $p['ton_kho'] ?>" data-id="<?= $p['ma_sp'] ?>" aria-label="Tồn kho"></td>
      <td><?= $p['so_danh_gia'] ? stars((float) $p['xep_hang']) . ' <small class="text-muted">(' . $p['so_danh_gia'] . ')</small>' : '<span class="text-muted small">—</span>' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="<?= url('product.php?id=' . $p['ma_sp']) ?>" target="_blank" rel="noopener" title="Xem trên cửa hàng"><i class="fa-regular fa-eye"></i></a>
        <a class="btn btn-sm btn-outline-primary" href="<?= url('admin/product-form.php?id=' . $p['ma_sp']) ?>" title="Sửa"><i class="fa-regular fa-pen-to-square"></i></a>
        <form class="d-inline" action="<?= url('actions/admin/product.php') ?>" method="post" data-confirm="Xoá sản phẩm “<?= e($p['ten']) ?>”? Lịch sử đơn hàng vẫn được giữ lại.">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= $p['ma_sp'] ?>">
          <button class="btn btn-sm btn-outline-danger" title="Xoá"><i class="fa-regular fa-trash-can"></i></button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6"><div class="empty"><i class="fa-solid fa-box-open"></i><h5>Không có sản phẩm nào</h5></div></td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<p class="small text-muted mt-2 mb-0">Mẹo: sửa trực tiếp ô “Tồn kho” rồi nhấn ra ngoài để lưu.</p>
<?php include ROOT_PATH . '/views/partials/pagination.php'; require ROOT_PATH . '/views/admin/footer.php';
