<?php
/** Gợi ý sản phẩm cùng loại (điện thoại/phụ kiện) để so sánh. GET ?id=<sp hiện tại>&q=<từ khoá> */
require_once __DIR__ . '/../app/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$base = db_one('SELECT dm.loai FROM san_pham sp JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE sp.ma_sp = ?', [$id]);
if (!$base) json_response([]);

$sql = 'SELECT sp.ma_sp, sp.ten, sp.anh_dai_dien, sp.gia_ban FROM san_pham sp JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE dm.loai = ? AND sp.ma_sp <> ?';
$params = [$base['loai'], $id];
if ($q !== '') { $sql .= ' AND sp.ten LIKE ?'; $params[] = '%' . $q . '%'; }
$sql .= ' ORDER BY sp.ten LIMIT 20';

json_response(array_map(fn($r) => [
    'id' => (int) $r['ma_sp'], 'name' => $r['ten'], 'image' => img($r['anh_dai_dien']), 'price' => money($r['gia_ban']),
], db_all($sql, $params)));
