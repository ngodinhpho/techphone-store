<?php
/**
 * Header dùng chung cho trang khách.
 * Biến đầu vào (tuỳ chọn): $page_title, $page_desc, $active ('home'|'phone'|'accessory'|'flash'|'contact')
 */
$page_title = $page_title ?? cfg('app.name');
$active     = $active ?? '';
$user       = current_user();
$cartCount  = cart_count();
$phoneCats  = categories_all('dien_thoai');
$accCats    = categories_all('phu_kien');
$fullTitle  = $page_title === cfg('app.name') ? $page_title . ' — Điện thoại & phụ kiện chính hãng' : $page_title . ' | ' . cfg('app.name');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($fullTitle) ?></title>
  <meta name="description" content="<?= e($page_desc ?? 'Tech Phone - mua điện thoại, phụ kiện chính hãng giá tốt, giao nhanh toàn quốc.') ?>">
  <link rel="icon" type="image/png" href="<?= asset('img/logo-web.png') ?>">
  <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');</script>
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/fontawesome/css/all.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body data-base="<?= e(base_url()) ?>" data-csrf="<?= e(csrf_token()) ?>">

<div class="topbar d-none d-md-block">
  <div class="container d-flex justify-content-between py-1">
    <span><i class="fa-solid fa-truck-fast me-1"></i> Giao hàng toàn quốc · Đổi trả trong <?= RETURN_WINDOW_DAYS ?> ngày</span>
    <span>
      <a href="tel:<?= e(preg_replace('/\s/', '', cfg('shop.phone'))) ?>"><i class="fa-solid fa-phone me-1"></i><?= e(cfg('shop.phone')) ?></a>
      <span class="mx-2 opacity-50">|</span>
      <a href="<?= url('index.php#contact') ?>">Liên hệ</a>
    </span>
  </div>
</div>

<header class="site-header">
  <nav class="navbar navbar-expand-lg">
    <div class="container gap-2">
      <a class="brand navbar-brand m-0" href="<?= url('index.php') ?>" aria-label="Tech Phone - Trang chủ">
        <img class="logo-mark" src="<?= asset('img/logo-web.png') ?>" alt="">
        <img class="word d-none d-sm-block" src="<?= asset('img/name-website.png') ?>" alt="Tech Phone">
      </a>

      <form class="search-box order-lg-1 d-none d-lg-block" action="<?= url('products.php') ?>" method="get" role="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input class="form-control" type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Bạn muốn tìm điện thoại, phụ kiện nào?" aria-label="Tìm kiếm">
      </form>

      <div class="d-flex align-items-center ms-auto order-lg-3 gap-1">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Đổi giao diện sáng/tối"><i class="fa-regular fa-moon"></i></button>
        <a class="icon-btn" href="<?= url('cart.php') ?>" aria-label="Giỏ hàng">
          <i class="fa-solid fa-bag-shopping"></i>
          <?php if ($cartCount > 0): ?><span class="count" id="cartCount"><?= $cartCount ?></span><?php endif; ?>
        </a>
        <?php if ($user): ?>
          <div class="dropdown">
            <button class="btn user-btn ms-1" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="avatar" style="width:30px;height:30px;font-size:.8rem"><?= e(mb_strtoupper(mb_substr($user['ten'], 0, 1))) ?></span>
              <span class="name d-none d-md-inline"><?= e($user['ten']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php if ($user['vai_tro'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= url('admin/') ?>"><i class="fa-solid fa-gauge-high me-2"></i>Trang quản trị</a></li>
                <li><hr class="dropdown-divider"></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="<?= url('account.php') ?>"><i class="fa-regular fa-user me-2"></i>Tài khoản</a></li>
              <li><a class="dropdown-item" href="<?= url('account.php?tab=orders') ?>"><i class="fa-solid fa-box me-2"></i>Đơn hàng của tôi</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="<?= url('actions/auth.php') ?>" method="post" class="m-0">
                  <?= csrf_field() ?><input type="hidden" name="action" value="logout">
                  <button class="dropdown-item text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất</button>
                </form>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a class="btn btn-primary ms-1" href="<?= url('login.php') ?>">Đăng nhập</a>
        <?php endif; ?>
        <button class="icon-btn d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
      </div>

      <div class="collapse navbar-collapse order-lg-2" id="mainNav">
        <form class="search-box d-lg-none my-3 mw-100" action="<?= url('products.php') ?>" method="get" role="search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input class="form-control" type="search" name="q" placeholder="Tìm sản phẩm…" aria-label="Tìm kiếm">
        </form>
        <ul class="navbar-nav nav-main ms-lg-3 gap-lg-1">
          <li class="nav-item"><a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Trang chủ</a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= $active === 'phone' ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">Điện thoại</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item fw-semibold" href="<?= url('products.php?type=phone') ?>">Tất cả điện thoại</a></li>
              <?php foreach ($phoneCats as $c): ?>
                <li><a class="dropdown-item" href="<?= url('products.php?category[]=' . $c['ma_dm']) ?>"><?= e($c['ten']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= $active === 'accessory' ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">Phụ kiện</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item fw-semibold" href="<?= url('products.php?type=accessory') ?>">Tất cả phụ kiện</a></li>
              <?php foreach ($accCats as $c): ?>
                <li><a class="dropdown-item" href="<?= url('products.php?category[]=' . $c['ma_dm']) ?>"><?= e($c['ten']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
          <li class="nav-item"><a class="nav-link <?= $active === 'flash' ? 'active' : '' ?>" href="<?= url('products.php?flash=1') ?>">Flash Sale</a></li>
          <li class="nav-item"><a class="nav-link <?= $active === 'contact' ? 'active' : '' ?>" href="<?= url('index.php#contact') ?>">Liên hệ</a></li>
        </ul>
      </div>
    </div>
  </nav>
</header>

<div class="toast-stack" id="toastStack" aria-live="polite">
  <?php foreach (flash_pull() as $toast):
    $icon = ['success' => 'fa-circle-check', 'danger' => 'fa-circle-exclamation', 'error' => 'fa-circle-exclamation', 'warning' => 'fa-triangle-exclamation'][$toast['type']] ?? 'fa-circle-info'; ?>
    <div class="toast-tp <?= e($toast['type']) ?>" role="alert"><i class="fa-solid <?= $icon ?>"></i><div><?= e($toast['message']) ?></div><button type="button" class="btn-close" aria-label="Đóng"></button></div>
  <?php endforeach; ?>
</div>
<main>
