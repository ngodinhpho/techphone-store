<?php
require_once __DIR__ . '/app/bootstrap.php';
require ROOT_PATH . '/views/partials/auth-top.php';

$page_title = 'Đăng ký';
require ROOT_PATH . '/views/layout/header.php';
?>
<div class="container auth-wrap"><div class="card auth-card">
  <img class="brand-mark" src="<?= asset('img/logo-web.png') ?>" alt="">
  <h1 class="h4 text-center mb-1">Tạo tài khoản</h1>
  <p class="text-center text-muted mb-4">Theo dõi đơn hàng và nhận ưu đãi thành viên</p>
  <form action="<?= url('actions/auth.php') ?>" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="register">
    <div class="mb-3"><label class="form-label" for="name">Họ và tên</label><input class="form-control" id="name" name="name" required minlength="2" maxlength="100" value="<?= e(old('name')) ?>" autocomplete="name"></div>
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" required value="<?= e(old('email', $_GET['email'] ?? '')) ?>" autocomplete="email"></div>
    <div class="mb-3"><label class="form-label" for="password">Mật khẩu</label>
      <div class="input-icon"><input class="form-control" id="password" type="password" name="password" required minlength="6" autocomplete="new-password"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div>
      <div class="form-text">Tối thiểu 6 ký tự.</div></div>
    <div class="mb-3"><label class="form-label" for="confirm">Nhập lại mật khẩu</label>
      <div class="input-icon"><input class="form-control" id="confirm" type="password" name="confirm_password" required autocomplete="new-password"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div></div>
    <button class="btn btn-primary w-100 mt-2">Đăng ký</button>
  </form>
  <p class="text-center mt-4 mb-0 text-muted">Đã có tài khoản? <a class="fw-semibold" href="<?= url('login.php') ?>">Đăng nhập</a></p>
</div></div>
<?php clear_old(); require ROOT_PATH . '/views/layout/footer.php';
