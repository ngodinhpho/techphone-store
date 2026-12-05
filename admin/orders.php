<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$status = (string) ($_GET['status'] ?? 'all');
$q = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1']; $params = [];
if ($status === 'requests') $where[] = "trang_thai_yeu_cau IN ('cho_huy','cho_tra_hang')";
elseif (isset(ORDER_FLOW[$status])) { $where[] = 'trang_thai = ?'; $params[] = $status; }
else $status = 'all';
if ($q !== '') {
    $where[] = '(ma_dh = ? OR ten_khach_hang LIKE ? OR email_khach_hang LIKE ? OR sdt_khach_hang LIKE ?)';
    array_push($params, ctype_digit($q) ? (int) $q : 0, "%$q%", "%$q%", "%$q%");
}
$from = ' FROM don_hang WHERE ' . implode(' AND ', $where);
$pager = paginate((int) db_val('SELECT COUNT(*)' . $from, $params), cfg('shop.admin_per_page'), (int) ($_GET['page'] ?? 1));
$orders = db_all('SELECT * ' . $from . ' ORDER BY ngay_dat_hang DESC LIMIT ? OFFSET ?', array_merge($params, [$pager['per_page'], $pager['offset']]));

$counts = array_column(db_all('SELECT trang_thai, COUNT(*) n FROM don_hang GROUP BY trang_thai'), 'n', 'trang_thai');
$requestCount = (int) db_val("SELECT COUNT(*) FROM don_hang WHERE trang_thai_yeu_cau IN ('cho_huy','cho_tra_hang')");

$page_title = 'Đơn hàng';
$admin_active = 'orders';
require ROOT_PATH . '/views/admin/header.php';
?>
<ul class="nav nav-pills gap-1 mb-3 flex-wrap">
  <li class="nav-item"><a class="nav-link <?= $status === 'all' ? 'active' : '' ?>" href="?status=all">Tất cả <span class="opacity-75">(<?= array_sum($counts) ?>)</span></a></li>
  <?php foreach (ORDER_FLOW as $key => $_): ?>
    <li class="nav-item"><a class="nav-link <?= $status === $key ? 'active' : '' ?>" href="?status=<?= $key ?>"><?= e(order_status_meta($key)[0]) ?> <span class="opacity-75">(<?= (int) ($counts[$key] ?? 0) ?>)</span></a></li>
  <?php endforeach; ?>
  <li class="nav-item"><a class="nav-link <?= $status === 'requests' ? 'active' : '' ?>" href="?status=requests"><i class="fa-solid fa-bell me-1"></i>Yêu cầu huỷ/trả <span class="badge bg-danger ms-1"><?= $requestCount ?></span></a></li>
</ul>
<div class="toolbar">
  <form class="d-flex gap-2" method="get"><input type="hidden" name="status" value="<?= e($status) ?>">
    <input class="form-control" style="width:280px" type="search" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên, email, SĐT…"><button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button></form>
</div>

<div class="card"><div class="table-responsive"><table class="table table-tp">
  <thead><tr><th>Mã</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead><tbody>
  <?php foreach ($orders as $o): $next = ORDER_FLOW[$o['trang_thai']] ?? []; $req = in_array($o['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true); ?>
    <tr>
      <td><a class="fw-semibold" href="<?= url('admin/order-detail.php?id=' . $o['ma_dh']) ?>">#<?= $o['ma_dh'] ?></a></td>
      <td><div class="fw-semibold"><?= e($o['ten_khach_hang']) ?></div><div class="small text-muted"><?= e($o['sdt_khach_hang']) ?></div></td>
      <td class="text-nowrap"><?= fmt_date($o['ngay_dat_hang']) ?></td>
      <td class="fw-semibold"><?= money($o['tong_tien']) ?></td>
      <td><span class="small"><?= $o['phuong_thuc_thanh_toan'] === 'bank_transfer' ? 'Chuyển khoản' : 'COD' ?></span><br><?= $o['da_thanh_toan'] ? '<span class="badge badge-soft bg-success">Đã thu</span>' : '<span class="badge badge-soft bg-warning">Chưa thu</span>' ?></td>
      <td><?= order_status_badge($o['trang_thai']) ?><?php if ($req): ?><div class="small text-danger fw-semibold mt-1"><i class="fa-solid fa-bell me-1"></i><?= e(request_status_label($o['trang_thai_yeu_cau'])) ?></div><?php endif; ?></td>
      <td class="text-end text-nowrap">
        <?php if ($next && !$req): ?>
          <form class="d-inline-flex gap-1" action="<?= url('actions/admin/order.php') ?>" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="order_id" value="<?= $o['ma_dh'] ?>">
            <select class="form-select form-select-sm w-auto" name="new_status" aria-label="Chuyển trạng thái"><?php foreach ($next as $n): ?><option value="<?= $n ?>"><?= e(order_status_meta($n)[0]) ?></option><?php endforeach; ?></select>
            <button class="btn btn-sm btn-primary" title="Cập nhật"><i class="fa-solid fa-check"></i></button></form>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= url('admin/order-detail.php?id=' . $o['ma_dh']) ?>" title="Chi tiết"><i class="fa-regular fa-eye"></i></a>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="7"><div class="empty"><i class="fa-solid fa-receipt"></i><h5>Không có đơn hàng phù hợp</h5></div></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php include ROOT_PATH . '/views/partials/pagination.php'; require ROOT_PATH . '/views/admin/footer.php';
