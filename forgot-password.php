<?php
require_once __DIR__ . '/app/bootstrap.php';
require ROOT_PATH . '/views/partials/auth-top.php';

$page_title = 'Quên mật khẩu';
require ROOT_PATH . '/views/layout/header.php';
?>
<div class="container auth-wrap"><div class="card auth-card">
  <div class="avatar mx-auto mb-3" style="width:56px;height:56px;font-size:1.4rem"><i class="fa-solid fa-key"></i></div>
  <h1 class="h4 text-center mb-1">Quên mật khẩu?</h1>
  <p class="text-center text-muted mb-4">Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết đặt lại mật khẩu.</p>
  <form action="<?= url('actions/auth.php') ?>" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="forgot">
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" required autofocus></div>
    <button class="btn btn-primary w-100">Gửi liên kết</button>
  </form>
  <p class="text-center mt-4 mb-0"><a href="<?= url('login.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Quay lại đăng nhập</a></p>
</div></div>
<?php require ROOT_PATH . '/views/layout/footer.php';
