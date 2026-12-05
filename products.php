<?php
require_once __DIR__ . '/app/bootstrap.php';

$filters = [
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'type'        => in_array($_GET['type'] ?? '', ['phone', 'accessory'], true) ? $_GET['type'] : '',
    'category'    => array_values(array_filter(array_map('intval', (array) ($_GET['category'] ?? [])))),
    'condition'   => in_array($_GET['condition'] ?? '', ['new', 'old'], true) ? $_GET['condition'] : '',
    'price_range' => array_values(array_intersect((array) ($_GET['price_range'] ?? []), array_keys(PRICE_RANGES))),
    'price_min'   => $_GET['price_min'] ?? '',
    'price_max'   => $_GET['price_max'] ?? '',
    'rating'      => (int) ($_GET['rating'] ?? 0),
    'ram'         => (array) ($_GET['ram'] ?? []),
    'storage'     => (array) ($_GET['storage'] ?? []),
    'resolution'  => (array) ($_GET['resolution'] ?? []),
    'flash'       => !empty($_GET['flash']),
    'in_stock'    => !empty($_GET['in_stock']),
    'sort'        => array_key_exists($_GET['sort'] ?? '', SORT_OPTIONS) ? $_GET['sort'] : 'newest',
];

// Xác định ngữ cảnh: có đang xem phụ kiện không (ẩn bộ lọc thông số điện thoại)
$selected = array_filter(array_map('category_find', $filters['category']));
$onlyAccessories = $filters['type'] === 'accessory'
    || ($selected && !array_filter($selected, fn($c) => $c['loai'] === 'dien_thoai'));
$showSpecFilters = !$onlyAccessories;

$result = products_query($filters, max(1, (int) ($_GET['page'] ?? 1)), cfg('shop.per_page'));
$rows = $result['rows']; $pager = $result['pager'];

// Tiêu đề trang
if ($filters['q'] !== '')            $title = 'Kết quả cho “' . $filters['q'] . '”';
elseif (count($selected) === 1)      $title = reset($selected)['ten'];
elseif ($filters['flash'])           $title = 'Flash Sale';
elseif ($filters['type'] === 'phone')     $title = 'Điện thoại';
elseif ($filters['type'] === 'accessory') $title = 'Phụ kiện';
else                                 $title = 'Tất cả sản phẩm';

$active = $filters['flash'] ? 'flash' : ($onlyAccessories ? 'accessory' : ($filters['type'] === 'phone' || $selected ? 'phone' : ''));
$page_title = $title;
$crumbs = [[$title, null]];

// Danh sách "chip" bộ lọc đang áp dụng, mỗi chip có link bỏ lọc
$chips = [];
$drop = function (string $key, $value = null) {
    $q = $_GET; unset($q['page']);
    if ($value === null || !is_array($q[$key] ?? null)) unset($q[$key]);
    else { $q[$key] = array_values(array_diff($q[$key], [(string) $value])); if (!$q[$key]) unset($q[$key]); }
    return '?' . http_build_query($q);
};
foreach ($selected as $c)  $chips[] = [$c['ten'], $drop('category', $c['ma_dm'])];
foreach ($filters['price_range'] as $r) $chips[] = [PRICE_RANGES[$r], $drop('price_range', $r)];
if ($filters['condition']) $chips[] = [$filters['condition'] === 'new' ? 'Máy mới' : 'Máy cũ', $drop('condition')];
if ($filters['rating'])    $chips[] = [$filters['rating'] . ' sao trở lên', $drop('rating')];
foreach ($filters['ram'] as $v)        $chips[] = ['RAM ' . $v . 'GB', $drop('ram', $v)];
foreach ($filters['storage'] as $v)    $chips[] = ['Bộ nhớ ' . $v . (str_ends_with($v, 'TB') ? '' : 'GB'), $drop('storage', $v)];
foreach ($filters['resolution'] as $v) $chips[] = [FILTER_RESOLUTION[$v] ?? $v, $drop('resolution', $v)];
if ($filters['in_stock'])  $chips[] = ['Còn hàng', $drop('in_stock')];
if ($filters['flash'] && $title !== 'Flash Sale') $chips[] = ['Flash sale', $drop('flash')];
if ($filters['price_min'] !== '' || $filters['price_max'] !== '') $chips[] = ['Giá tuỳ chọn', '?' . http_build_query(array_diff_key($_GET, ['price_min' => 1, 'price_max' => 1, 'page' => 1]))];

$brandList = categories_all($onlyAccessories ? 'phu_kien' : null);
if ($filters['type'] === 'phone') $brandList = categories_all('dien_thoai');
$in = fn($arr, $v) => in_array((string) $v, array_map('strval', $arr), true) ? 'checked' : '';

ob_start(); ?>
<form method="get" action="<?= url('products.php') ?>" id="filterForm">
  <?php foreach (['q', 'type', 'sort', 'flash'] as $keep): if (!empty($_GET[$keep])): ?><input type="hidden" name="<?= $keep ?>" value="<?= e($_GET[$keep]) ?>"><?php endif; endforeach; ?>

  <div class="group"><h6><?= $onlyAccessories ? 'Loại phụ kiện' : 'Hãng / Danh mục' ?></h6>
    <?php foreach ($brandList as $c): ?>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="category[]" value="<?= $c['ma_dm'] ?>" id="cat<?= $c['ma_dm'] ?>" <?= $in($filters['category'], $c['ma_dm']) ?>>
      <label class="form-check-label" for="cat<?= $c['ma_dm'] ?>"><?= e($c['ten']) ?></label></div>
    <?php endforeach; ?>
  </div>

  <div class="group"><h6>Khoảng giá</h6>
    <?php foreach (PRICE_RANGES as $key => $label): ?>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="price_range[]" value="<?= $key ?>" id="pr<?= e($key) ?>" <?= $in($filters['price_range'], $key) ?>>
      <label class="form-check-label" for="pr<?= e($key) ?>"><?= $label ?></label></div>
    <?php endforeach; ?>
    <div class="d-flex gap-2 mt-2">
      <input class="form-control form-control-sm" type="number" min="0" step="100000" name="price_min" placeholder="Từ" value="<?= e($filters['price_min']) ?>" aria-label="Giá từ">
      <input class="form-control form-control-sm" type="number" min="0" step="100000" name="price_max" placeholder="Đến" value="<?= e($filters['price_max']) ?>" aria-label="Giá đến">
    </div>
  </div>

  <?php if ($showSpecFilters): ?>
  <div class="group"><h6>RAM</h6><div class="chip-group">
    <?php foreach (FILTER_RAM as $v): ?><input type="checkbox" name="ram[]" value="<?= $v ?>" id="ram<?= $v ?>" <?= $in($filters['ram'], $v) ?>><label for="ram<?= $v ?>"><?= $v ?> GB</label><?php endforeach; ?>
  </div></div>
  <div class="group"><h6>Bộ nhớ trong</h6><div class="chip-group">
    <?php foreach (FILTER_STORAGE as $v): ?><input type="checkbox" name="storage[]" value="<?= $v ?>" id="st<?= $v ?>" <?= $in($filters['storage'], $v) ?>><label for="st<?= $v ?>"><?= str_ends_with($v, 'TB') ? '1 TB' : $v . ' GB' ?></label><?php endforeach; ?>
  </div></div>
  <div class="group"><h6>Độ phân giải màn hình</h6><div class="chip-group">
    <?php foreach (FILTER_RESOLUTION as $v => $label): ?><input type="checkbox" name="resolution[]" value="<?= e($v) ?>" id="rs<?= e($v) ?>" <?= $in($filters['resolution'], $v) ?>><label for="rs<?= e($v) ?>"><?= e($label) ?></label><?php endforeach; ?>
  </div></div>
  <?php endif; ?>

  <div class="group"><h6>Tình trạng</h6>
    <?php foreach (['' => 'Tất cả', 'new' => 'Máy mới', 'old' => 'Máy cũ'] as $v => $label): if ($onlyAccessories && $v === 'old') continue; ?>
      <div class="form-check"><input class="form-check-input" type="radio" name="condition" value="<?= $v ?>" id="cond<?= $v ?: 'all' ?>" <?= $filters['condition'] === $v ? 'checked' : '' ?>><label class="form-check-label" for="cond<?= $v ?: 'all' ?>"><?= $label ?></label></div>
    <?php endforeach; ?>
    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="in_stock" value="1" id="instock" <?= $filters['in_stock'] ? 'checked' : '' ?>><label class="form-check-label" for="instock">Chỉ hiện sản phẩm còn hàng</label></div>
  </div>

  <div class="group"><h6>Đánh giá</h6>
    <?php foreach ([4, 3] as $n): ?>
      <div class="form-check"><input class="form-check-input" type="radio" name="rating" value="<?= $n ?>" id="rt<?= $n ?>" <?= $filters['rating'] === $n ? 'checked' : '' ?>><label class="form-check-label" for="rt<?= $n ?>"><?= stars($n) ?> trở lên</label></div>
    <?php endforeach; ?>
    <div class="form-check"><input class="form-check-input" type="radio" name="rating" value="0" id="rt0" <?= !$filters['rating'] ? 'checked' : '' ?>><label class="form-check-label" for="rt0">Tất cả</label></div>
  </div>

  <div class="d-flex gap-2 mt-2">
    <button class="btn btn-primary flex-fill">Áp dụng</button>
    <a class="btn btn-outline-secondary" href="<?= url('products.php' . ($filters['type'] ? '?type=' . $filters['type'] : '')) ?>">Xoá lọc</a>
  </div>
</form>
<?php $filterHtml = ob_get_clean();

require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4">
  <h1 class="page-title"><?= e($title) ?></h1>
  <div class="row g-4">
    <aside class="col-lg-3 d-none d-lg-block"><div class="card filter-card"><?= $filterHtml ?></div></aside>

    <div class="col-lg-9">
      <div class="result-bar">
        <div class="d-flex align-items-center gap-3">
          <button class="btn btn-outline-primary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#filterCanvas"><i class="fa-solid fa-sliders me-1"></i>Bộ lọc</button>
          <span class="text-muted"><strong class="text-body"><?= $pager['total'] ?></strong> sản phẩm</span>
        </div>
        <form method="get" class="d-flex align-items-center gap-2">
          <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') continue;
            foreach ((array) $v as $vv): ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>"><?php endforeach; endforeach; ?>
          <label for="sort" class="small text-muted mb-0">Sắp xếp</label>
          <select class="form-select form-select-sm" name="sort" id="sort" onchange="this.form.submit()" style="width:auto">
            <?php foreach (SORT_OPTIONS as $k => $label): ?><option value="<?= $k ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
          </select>
        </form>
      </div>

      <?php if ($chips): ?><div class="active-filters">
        <?php foreach ($chips as [$label, $href]): ?><a href="<?= e($href) ?>"><?= e($label) ?> <i class="fa-solid fa-xmark ms-1"></i></a><?php endforeach; ?>
      </div><?php endif; ?>

      <?php if (!$rows): ?>
        <div class="empty card"><i class="fa-regular fa-face-frown"></i><h5>Không tìm thấy sản phẩm phù hợp</h5>
          <p>Hãy thử bỏ bớt bộ lọc hoặc tìm bằng từ khoá khác.</p>
          <div><a class="btn btn-primary" href="<?= url('products.php') ?>">Xem tất cả sản phẩm</a></div></div>
      <?php else: ?>
        <div class="row g-3 row-cols-2 row-cols-md-3">
          <?php foreach ($rows as $p): ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php endforeach; ?>
        </div>
        <?php include ROOT_PATH . '/views/partials/pagination.php'; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="offcanvas offcanvas-start" tabindex="-1" id="filterCanvas" aria-labelledby="filterCanvasLabel" style="background:var(--tp-surface)">
  <div class="offcanvas-header"><h5 class="offcanvas-title" id="filterCanvasLabel">Bộ lọc</h5><button class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng"></button></div>
  <div class="offcanvas-body filter-card pt-0"><?= str_replace(['id="', 'for="'], ['id="m_', 'for="m_'], str_replace('id="filterForm"', 'id="filterFormMobile"', $filterHtml)) ?></div>
</div>
<?php require ROOT_PATH . '/views/layout/footer.php';
