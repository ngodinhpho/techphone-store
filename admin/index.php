<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$kpi = db_one("SELECT
    (SELECT COALESCE(SUM(tong_tien),0) FROM don_hang WHERE trang_thai = 'da_giao') AS revenue_total,
    (SELECT COALESCE(SUM(tong_tien),0) FROM don_hang WHERE trang_thai = 'da_giao' AND DATE_FORMAT(ngay_dat_hang,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')) AS revenue_month,
    (SELECT COUNT(*) FROM don_hang) AS orders_total,
    (SELECT COUNT(*) FROM don_hang WHERE trang_thai = 'dang_cho') AS orders_pending,
    (SELECT COUNT(*) FROM don_hang WHERE trang_thai_yeu_cau IN ('cho_huy','cho_tra_hang')) AS requests,
    (SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = 'user') AS customers,
    (SELECT COUNT(*) FROM san_pham) AS products,
    (SELECT COUNT(*) FROM san_pham WHERE ton_kho = 0) AS out_of_stock");

// Doanh thu 6 tháng gần nhất (đơn đã giao)
$months = [];
for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
foreach (db_all("SELECT DATE_FORMAT(ngay_dat_hang,'%Y-%m') AS m, SUM(tong_tien) AS t FROM don_hang
                 WHERE trang_thai = 'da_giao' AND ngay_dat_hang >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH), '%Y-%m-01') GROUP BY m") as $r) {
    if (isset($months[$r['m']])) $months[$r['m']] = (float) $r['t'];
}
$statusCounts = array_column(db_all('SELECT trang_thai, COUNT(*) AS n FROM don_hang GROUP BY trang_thai'), 'n', 'trang_thai');

$lowStock = db_all('SELECT ma_sp, ten, ton_kho, anh_dai_dien FROM san_pham WHERE ton_kho <= 5 ORDER BY ton_kho, ten LIMIT 6');
$top = db_all("SELECT c.ten_sp, c.ma_sp, SUM(c.so_luong) AS da_ban FROM chi_tiet_don_hang c JOIN don_hang d ON d.ma_dh = c.ma_dh
                WHERE d.trang_thai NOT IN ('da_huy','da_tra_hang') GROUP BY c.ma_sp, c.ten_sp ORDER BY da_ban DESC LIMIT 5");
$recent = db_all('SELECT ma_dh, ten_khach_hang, tong_tien, trang_thai, ngay_dat_hang FROM don_hang ORDER BY ngay_dat_hang DESC LIMIT 6');

$page_title = 'Tổng quan';
$admin_active = 'dashboard';
require ROOT_PATH . '/views/admin/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="card stat good"><span class="ico"><i class="fa-solid fa-sack-dollar"></i></span><div><div class="num"><?= money($kpi['revenue_month']) ?></div><div class="lbl">Doanh thu tháng này</div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card stat"><span class="ico"><i class="fa-solid fa-receipt"></i></span><div><div class="num"><?= number_format($kpi['orders_total']) ?></div><div class="lbl">Tổng đơn hàng · <?= money($kpi['revenue_total']) ?> đã thu</div></div></div></div>
  <div class="col-sm-6 col-xl-3"><a class="card stat warn text-body" href="<?= url('admin/orders.php?status=dang_cho') ?>"><span class="ico"><i class="fa-solid fa-hourglass-half"></i></span><div><div class="num"><?= (int) $kpi['orders_pending'] ?></div><div class="lbl">Đơn chờ xác nhận<?= $kpi['requests'] ? ' · ' . (int) $kpi['requests'] . ' yêu cầu huỷ/trả' : '' ?></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><div class="card stat"><span class="ico"><i class="fa-solid fa-users"></i></span><div><div class="num"><?= number_format($kpi['customers']) ?></div><div class="lbl"><?= (int) $kpi['products'] ?> sản phẩm · <?= (int) $kpi['out_of_stock'] ?> hết hàng</div></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8"><div class="card p-4"><h5 class="mb-3">Doanh thu 6 tháng gần nhất</h5><?php if (array_sum($months) > 0): ?><div class="chart-box"><canvas id="revenueChart"></canvas></div><?php else: ?><div class="empty" style="padding:5rem 1rem"><i class="fa-solid fa-chart-column"></i><h5>Chưa có doanh thu</h5><p class="mb-0">Doanh thu được tính từ các đơn hàng ở trạng thái “Đã giao”.</p></div><?php endif; ?></div></div>
  <div class="col-lg-4"><div class="card p-4"><h5 class="mb-3">Đơn hàng theo trạng thái</h5><?php if ($statusData = array_sum($statusCounts)): ?><div class="chart-box"><canvas id="statusChart"></canvas></div><?php else: ?><div class="empty"><i class="fa-solid fa-receipt"></i><p class="mb-0">Chưa có đơn hàng.</p></div><?php endif; ?></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card"><div class="p-4 pb-2 d-flex justify-content-between"><h5 class="mb-0">Đơn hàng mới nhất</h5><a href="<?= url('admin/orders.php') ?>">Xem tất cả</a></div>
    <div class="table-responsive"><table class="table table-tp"><thead><tr><th>Mã</th><th>Khách hàng</th><th>Tổng</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($recent as $o): ?><tr><td><a class="fw-semibold" href="<?= url('admin/order-detail.php?id=' . $o['ma_dh']) ?>">#<?= $o['ma_dh'] ?></a></td><td><?= e(str_limit($o['ten_khach_hang'], 22)) ?></td><td><?= money($o['tong_tien']) ?></td><td><?= order_status_badge($o['trang_thai']) ?></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-3"><div class="card p-4 h-100"><h5 class="mb-3">Bán chạy</h5>
    <?php foreach ($top as $i => $t): ?><div class="d-flex justify-content-between gap-2 py-2 <?= $i ? 'border-top' : '' ?>"><span class="small"><?= e(str_limit($t['ten_sp'], 34)) ?></span><strong><?= (int) $t['da_ban'] ?></strong></div><?php endforeach; ?>
    <?php if (!$top): ?><p class="text-muted small mb-0">Chưa có dữ liệu bán hàng.</p><?php endif; ?></div></div>
  <div class="col-lg-3"><div class="card p-4 h-100"><h5 class="mb-3">Sắp hết hàng</h5>
    <?php foreach ($lowStock as $i => $s): ?><a class="d-flex justify-content-between gap-2 py-2 text-body <?= $i ? 'border-top' : '' ?>" href="<?= url('admin/product-form.php?id=' . $s['ma_sp']) ?>"><span class="small"><?= e(str_limit($s['ten'], 30)) ?></span><span class="badge badge-soft bg-<?= $s['ton_kho'] == 0 ? 'danger' : 'warning' ?>"><?= (int) $s['ton_kho'] ?></span></a><?php endforeach; ?>
    <?php if (!$lowStock): ?><p class="text-muted small mb-0">Tồn kho ổn định.</p><?php endif; ?></div></div>
</div>
<?php
$labelMap = array_map(fn($m) => 'T' . date('n/Y', strtotime($m . '-01')), array_keys($months));
$statusLabels = []; $statusData = []; $statusColors = ['dang_cho' => '#e0a100', 'dang_xac_nhan' => '#0b95bf', 'dang_giao' => '#0b6bf0', 'da_giao' => '#138a52', 'da_huy' => '#e5383b', 'da_tra_hang' => '#64708a'];
$colors = [];
foreach ($statusCounts as $k => $n) { $statusLabels[] = order_status_meta($k)[0]; $statusData[] = (int) $n; $colors[] = $statusColors[$k] ?? '#999'; }
$extra_scripts = '<script src="' . asset('vendor/chartjs/chart.umd.min.js') . '"></script><script>
(() => {
  const css = getComputedStyle(document.documentElement);
  const grid = css.getPropertyValue("--tp-line").trim(), text = css.getPropertyValue("--tp-muted").trim();
  Chart.defaults.font.family = "Be Vietnam Pro, sans-serif"; Chart.defaults.color = text;
  const rc = document.getElementById("revenueChart"); if (rc) new Chart(rc, { type: "bar",
    data: { labels: ' . json_encode($labelMap) . ', datasets: [{ label: "Doanh thu", data: ' . json_encode(array_values($months)) . ', backgroundColor: "#0b6bf0", borderRadius: 6, maxBarThickness: 46 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => TP.money(c.parsed.y) } } },
      scales: { y: { beginAtZero: true, grid: { color: grid }, ticks: { callback: v => v >= 1e6 ? (v / 1e6) + " tr" : v } }, x: { grid: { display: false } } } } });
  const sc = document.getElementById("statusChart"); if (sc) new Chart(sc, { type: "doughnut",
    data: { labels: ' . json_encode($statusLabels, JSON_UNESCAPED_UNICODE) . ', datasets: [{ data: ' . json_encode($statusData) . ', backgroundColor: ' . json_encode($colors) . ', borderWidth: 0 }] },
    options: { maintainAspectRatio: false, cutout: "62%", plugins: { legend: { position: "bottom", labels: { boxWidth: 12, usePointStyle: true } } } } });
})();
</script>';
require ROOT_PATH . '/views/admin/footer.php';
