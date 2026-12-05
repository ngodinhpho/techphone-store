<?php
$active = '';
require ROOT_PATH . '/views/layout/header.php';
?>
<div class="container"><div class="empty py-5 my-5">
  <h1 class="display-1 fw-bold text-primary"><?= (int) $error_code ?></h1>
  <h4><?= e($page_title) ?></h4>
  <p><?= e($error_message) ?></p>
  <a class="btn btn-primary mt-2" href="<?= url('index.php') ?>"><i class="fa-solid fa-house me-1"></i>Về trang chủ</a>
</div></div>
<?php require ROOT_PATH . '/views/layout/footer.php';
