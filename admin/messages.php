<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$status = in_array($_GET['status'] ?? '', ['moi', 'da_doc', 'da_tra_loi'], true) ? $_GET['status'] : '';
$where = $status ? 'WHERE trang_thai = ?' : '';
$params = $status ? [$status] : [];
$pager = paginate((int) db_val("SELECT COUNT(*) FROM tin_nhan_lien_he $where", $params), 10, (int) ($_GET['page'] ?? 1));
$msgs = db_all("SELECT * FROM tin_nhan_lien_he $where ORDER BY ngay_gui DESC LIMIT ? OFFSET ?", array_merge($params, [$pager['per_page'], $pager['offset']]));
$counts = array_column(db_all('SELECT trang_thai, COUNT(*) n FROM tin_nhan_lien_he GROUP BY trang_thai'), 'n', 'trang_thai');
$labels = ['moi' => ['Mới', 'danger'], 'da_doc' => ['Đã đọc', 'secondary'], 'da_tra_loi' => ['Đã trả lời', 'success']];

$page_title = 'Tin nhắn liên hệ';
$admin_active = 'messages';
require ROOT_PATH . '/views/admin/header.php';
?>
<ul class="nav nav-pills gap-1 mb-3">
  <li class="nav-item"><a class="nav-link <?= $status === '' ? 'active' : '' ?>" href="?">Tất cả <span class="opacity-75">(<?= array_sum($counts) ?>)</span></a></li>
  <?php foreach ($labels as $k => [$l]): ?><li class="nav-item"><a class="nav-link <?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?> <span class="opacity-75">(<?= (int) ($counts[$k] ?? 0) ?>)</span></a></li><?php endforeach; ?>
</ul>

<?php if (!$msgs): ?><div class="card empty"><i class="fa-regular fa-envelope-open"></i><h5>Không có tin nhắn</h5></div><?php endif; ?>
<?php foreach ($msgs as $m): [$lbl, $color] = $labels[$m['trang_thai']]; ?>
  <div class="card p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2">
      <div><strong><?= e($m['ten_nguoi_gui']) ?></strong> <a class="text-muted small" href="mailto:<?= e($m['email_nguoi_gui']) ?>">&lt;<?= e($m['email_nguoi_gui']) ?>&gt;</a></div>
      <div class="d-flex align-items-center gap-2"><small class="text-muted"><?= fmt_date($m['ngay_gui']) ?></small><span class="badge badge-soft bg-<?= $color ?>"><?= $lbl ?></span></div>
    </div>
    <p class="my-3"><?= nl2br(e($m['noi_dung_tin_nhan'])) ?></p>
    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#reply<?= $m['ma_tlh'] ?>"><i class="fa-solid fa-reply me-1"></i>Trả lời</button>
      <?php if ($m['trang_thai'] === 'moi'): ?><form action="<?= url('actions/admin/message.php') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="message_id" value="<?= $m['ma_tlh'] ?>"><button class="btn btn-sm btn-outline-secondary">Đánh dấu đã đọc</button></form><?php endif; ?>
      <form action="<?= url('actions/admin/message.php') ?>" method="post" data-confirm="Xoá tin nhắn này?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="message_id" value="<?= $m['ma_tlh'] ?>"><button class="btn btn-sm btn-outline-danger">Xoá</button></form>
    </div>
    <form class="collapse mt-3" id="reply<?= $m['ma_tlh'] ?>" action="<?= url('actions/admin/message.php') ?>" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="message_id" value="<?= $m['ma_tlh'] ?>">
      <textarea class="form-control mb-2" name="reply" rows="4" required placeholder="Nội dung phản hồi sẽ được gửi tới email của khách…"></textarea>
      <button class="btn btn-primary"><i class="fa-regular fa-paper-plane me-1"></i>Gửi phản hồi</button>
    </form>
  </div>
<?php endforeach; ?>
<?php include ROOT_PATH . '/views/partials/pagination.php'; require ROOT_PATH . '/views/admin/footer.php';
