<?php
/** Layout quản trị. Biến: $page_title, $admin_active ('dashboard'|'products'|'categories'|'orders'|'customers'|'messages') */
$admin = require_admin();
$admin_active = $admin_active ?? '';
$badgeOrders = (int) db_val("SELECT COUNT(*) FROM don_hang WHERE trang_thai = 'dang_cho' OR trang_thai_yeu_cau IN ('cho_huy','cho_tra_hang')");
$badgeMsgs   = (int) db_val("SELECT COUNT(*) FROM tin_nhan_lien_he WHERE trang_thai = 'moi'");
$menu = [
    ['dashboard', 'admin/',               'fa-gauge-high',   'Tổng quan', 0],
    ['products',  'admin/products.php',   'fa-mobile-screen','Sản phẩm', 0],
    ['categories','admin/categories.php', 'fa-layer-group',  'Danh mục', 0],
    ['orders',    'admin/orders.php',     'fa-receipt',      'Đơn hàng', $badgeOrders],
    ['customers', 'admin/customers.php',  'fa-users',        'Khách hàng', 0],
    ['messages',  'admin/messages.php',   'fa-envelope',     'Tin nhắn liên hệ', $badgeMsgs],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Quản trị') ?> | Quản trị <?= e(cfg('app.name')) ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="icon" type="image/png" href="<?= asset('img/logo-web.png') ?>">
  <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');</script>
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/fontawesome/css/all.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body data-base="<?= e(base_url()) ?>" data-csrf="<?= e(csrf_token()) ?>">
<div class="admin-shell">
  <aside class="admin-side" id="adminSide">
    <a class="brand" href="<?= url('admin/') ?>"><img src="<?= asset('img/logo-web.png') ?>" alt="" width="34" height="34"> Tech Phone</a>
    <div class="group-title">Quản lý</div>
    <?php foreach ($menu as [$key, $href, $icon, $label, $badge]): ?>
      <a class="item <?= $admin_active === $key ? 'active' : '' ?>" href="<?= url($href) ?>"><i class="fa-solid <?= $icon ?>"></i><?= $label ?><?php if ($badge): ?><span class="badge-count"><?= $badge ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <div class="group-title">Khác</div>
    <a class="item" href="<?= url('index.php') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i>Xem cửa hàng</a>
    <a class="item" href="<?= url('account.php') ?>"><i class="fa-regular fa-user"></i>Tài khoản của tôi</a>
  </aside>
  <div class="admin-main">
    <div class="admin-top">
      <button class="icon-btn d-lg-none" id="sideToggle" type="button" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
      <h1 class="admin-title"><?= e($page_title ?? '') ?></h1>
      <div class="ms-auto d-flex align-items-center gap-2">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Đổi giao diện sáng/tối"><i class="fa-regular fa-moon"></i></button>
        <span class="d-none d-md-inline text-muted small"><?= e($admin['ten']) ?></span>
        <form action="<?= url('actions/auth.php') ?>" method="post" class="m-0"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Đăng xuất</button></form>
      </div>
    </div>
    <div class="toast-stack" id="toastStack">
      <?php foreach (flash_pull() as $toast): $icon = ['success' => 'fa-circle-check', 'danger' => 'fa-circle-exclamation', 'warning' => 'fa-triangle-exclamation'][$toast['type']] ?? 'fa-circle-info'; ?>
        <div class="toast-tp <?= e($toast['type']) ?>" role="alert"><i class="fa-solid <?= $icon ?>"></i><div><?= e($toast['message']) ?></div><button type="button" class="btn-close" aria-label="Đóng"></button></div>
      <?php endforeach; ?>
    </div>
    <div class="admin-content">
