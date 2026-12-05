<?php
require_once __DIR__ . '/app/bootstrap.php';
require ROOT_PATH . '/views/partials/auth-top.php';

$token = (string) ($_GET['token'] ?? '');
$valid = $token !== '' && db_val('SELECT COUNT(*) FROM nguoi_dung WHERE token_khoi_phuc = ? AND token_het_han > NOW()', [hash('sha256', $token)]) > 0;

$page_title = 'Đặt lại mật khẩu';
require ROOT_PATH . '/views/layout/header.php';
?>
<div class="container auth-wrap"><div class="card auth-card">
  <?php if (!$valid): ?>
    <div class="empty p-0"><i class="fa-solid fa-link-slash"></i><h5>Liên kết không hợp lệ hoặc đã hết hạn</h5><p>Vui lòng yêu cầu gửi lại liên kết mới.</p>
      <a class="btn btn-primary" href="<?= url('forgot-password.php') ?>">Gửi lại liên kết</a></div>
  <?php else: ?>
    <h1 class="h4 text-center mb-4">Đặt mật khẩu mới</h1>
    <form action="<?= url('actions/auth.php') ?>" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="mb-3"><label class="form-label" for="password">Mật khẩu mới</label>
        <div class="input-icon"><input class="form-control" id="password" type="password" name="password" required minlength="6" autofocus autocomplete="new-password"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div></div>
      <div class="mb-3"><label class="form-label" for="confirm">Nhập lại mật khẩu</label>
        <div class="input-icon"><input class="form-control" id="confirm" type="password" name="confirm_password" required autocomplete="new-password"><button class="toggle-pass" type="button" aria-label="Hiện/ẩn mật khẩu"><i class="fa-regular fa-eye"></i></button></div></div>
      <button class="btn btn-primary w-100">Lưu mật khẩu</button>
    </form>
  <?php endif; ?>
</div></div>
<?php require ROOT_PATH . '/views/layout/footer.php';
