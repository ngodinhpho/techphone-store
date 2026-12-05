<?php
require_once __DIR__ . '/app/bootstrap.php';

$pages = [
    'privacy'  => 'Chính sách bảo mật',
    'shipping' => 'Chính sách vận chuyển',
    'terms'    => 'Điều khoản dịch vụ',
];
$key = $_GET['page'] ?? '';
if (!isset($pages[$key])) abort(404);

$page_title = $pages[$key];
$crumbs = [[$pages[$key], null]];
require ROOT_PATH . '/views/layout/header.php';
require ROOT_PATH . '/views/partials/breadcrumb.php';
?>
<div class="container pb-4" style="max-width:860px">
  <div class="card p-4 p-md-5">
    <h1 class="h2 mb-4"><?= e($pages[$key]) ?></h1>
    <div class="article-body"><?php include ROOT_PATH . '/views/policies/' . $key . '.php'; ?></div>
  </div>
</div>
<?php require ROOT_PATH . '/views/layout/footer.php';
