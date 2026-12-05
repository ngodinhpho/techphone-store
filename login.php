<?php
require_once __DIR__ . '/app/bootstrap.php';
require ROOT_PATH . '/views/partials/auth-top.php';

$page_title = 'Đăng nhập';
require ROOT_PATH . '/views/layout/header.php';
?>
<div class="container auth-wrap"><div class="card auth-card">
  <img class="brand-mark" src="<?= asset('img/logo-web.png') ?>" alt="">
  <h1 class="h4 text-center mb-1">Đăng nhập</h1>
  <p class="text-center text-muted mb-4">Chào mừng bạn quay lại <?= e(cfg('app.name')) ?></p>
  <form action="<?= url('actions/auth.php') ?>" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="login">
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" required autofocus autocomplete="username" value="<?= e(old('email')) ?>"></div>
    <div class="mb-2"><label class="form-label d-flex justify-content-between" for="password">Mật khẩu <a class="fw-normal small" href="<?= url('forgot-password.php') ?>">Quên mật khẩu?</a></label>
      <div class="input-icon"><input class="form-control" id="password" type="password" name="password" required autocomplete="current-password"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div></div>
    <button class="btn btn-primary w-100 mt-3">Đăng nhập</button>
  </form>
  <p class="text-center mt-4 mb-0 text-muted">Chưa có tài khoản? <a class="fw-semibold" href="<?= url('register.php') ?>">Đăng ký ngay</a></p>
</div></div>
<?php clear_old(); require ROOT_PATH . '/views/layout/footer.php';
