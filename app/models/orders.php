<?php
/** Nghiệp vụ đơn hàng: tạo đơn, đổi trạng thái, hoàn kho, yêu cầu huỷ/trả, hạng thành viên. */
declare(strict_types=1);

const RETURN_WINDOW_DAYS = 7;

/** Luồng trạng thái hợp lệ (admin). */
const ORDER_FLOW = [
    'dang_cho'      => ['dang_xac_nhan', 'da_huy'],
    'dang_xac_nhan' => ['dang_giao', 'da_huy'],
    'dang_giao'     => ['da_giao', 'da_huy'],
    'da_giao'       => ['da_tra_hang'],
    'da_huy'        => [],
    'da_tra_hang'   => [],
];

// ---------------- Hạng thành viên ----------------
function rank_discount_percent(?string $rank): int
{
    return (int) (cfg("ranks.$rank.discount") ?? 0);
}

function rank_order(): array
{
    return array_keys(cfg('ranks'));
}

function rank_for_spent(float $spent): ?string
{
    $result = null;
    foreach (cfg('ranks') as $key => $r) if ($spent >= $r['min_spent']) $result = $key;
    return $result;
}

function user_total_spent(int $uid): float
{
    return (float) db_val("SELECT COALESCE(SUM(tong_tien),0) FROM don_hang WHERE ma_nd = ? AND trang_thai = 'da_giao'", [$uid]);
}

/** Chỉ nâng hạng, không bao giờ tự hạ hạng (admin có thể chỉnh tay). */
function rank_upgrade_user(int $uid): void
{
    $new = rank_for_spent(user_total_spent($uid));
    if (!$new) return;
    $current = db_val('SELECT hang_thanh_vien FROM nguoi_dung WHERE ma_nd = ?', [$uid]);
    $order = rank_order();
    $curIdx = $current ? array_search($current, $order, true) : -1;
    if (array_search($new, $order, true) > $curIdx) {
        db_exec('UPDATE nguoi_dung SET hang_thanh_vien = ? WHERE ma_nd = ?', [$new, $uid]);
    }
}

// ---------------- Truy vấn ----------------
function order_find(int $id, ?int $uid = null): ?array
{
    $sql = 'SELECT * FROM don_hang WHERE ma_dh = ?';
    $params = [$id];
    if ($uid !== null) { $sql .= ' AND ma_nd = ?'; $params[] = $uid; }
    return db_one($sql, $params);
}

function order_items(int $id): array
{
    return db_all('SELECT * FROM chi_tiet_don_hang WHERE ma_dh = ? ORDER BY ma_ctdh', [$id]);
}

// ---------------- Tạo đơn ----------------
/**
 * Tạo đơn hàng trong 1 transaction: khoá dòng sản phẩm, kiểm tra tồn kho lần cuối,
 * lưu "ảnh chụp" tên/giá/biến thể, trừ kho. Ném RuntimeException nếu không đủ hàng.
 */
function order_create(array $user, array $lines, array $info, string $payment): int
{
    if (!$lines) throw new RuntimeException('Giỏ hàng trống.');
    if (!in_array($payment, ['cod', 'bank_transfer'], true)) $payment = 'cod';

    return db_transaction(function () use ($user, $lines, $info, $payment) {
        $need = [];
        foreach ($lines as $l) {
            $pid = (int) $l['product']['ma_sp'];
            $need[$pid] = ($need[$pid] ?? 0) + $l['qty'];
        }
        $ids = array_keys($need);
        $locked = db_all('SELECT ma_sp, ten, ton_kho FROM san_pham WHERE ma_sp IN (' . db_in($ids) . ') FOR UPDATE', $ids);
        $stock = array_column($locked, null, 'ma_sp');
        foreach ($need as $pid => $qty) {
            if (!isset($stock[$pid]) || (int) $stock[$pid]['ton_kho'] < $qty) {
                $name = $stock[$pid]['ten'] ?? 'Sản phẩm';
                throw new RuntimeException("«{$name}» không đủ số lượng trong kho. Vui lòng kiểm tra lại giỏ hàng.");
            }
        }

        $totals = cart_totals($lines, $user);
        $orderId = db_insert(
            'INSERT INTO don_hang (ma_nd, ten_khach_hang, email_khach_hang, sdt_khach_hang, dia_chi_giao_hang, ghi_chu,
                                   tam_tinh, giam_gia, tong_tien, phuong_thuc_thanh_toan)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$user['ma_nd'], $info['name'], $info['email'], $info['phone'], $info['address'], $info['notes'] ?: null,
             (int) $totals['subtotal'], (int) $totals['discount'], (int) $totals['total'], $payment]
        );

        foreach ($lines as $l) {
            db_insert(
                'INSERT INTO chi_tiet_don_hang (ma_dh, ma_sp, ten_sp, bien_the, anh_sp, so_luong, don_gia) VALUES (?,?,?,?,?,?,?)',
                [$orderId, $l['product']['ma_sp'], $l['product']['ten'], $l['label'] ?: null,
                 $l['product']['anh_dai_dien'], $l['qty'], (int) $l['unit_price']]
            );
        }
        foreach ($need as $pid => $qty) {
            db_exec('UPDATE san_pham SET ton_kho = ton_kho - ? WHERE ma_sp = ?', [$qty, $pid]);
        }
        return $orderId;
    });
}

// ---------------- Đổi trạng thái ----------------
function order_restock(int $orderId): void
{
    foreach (db_all('SELECT ma_sp, so_luong FROM chi_tiet_don_hang WHERE ma_dh = ? AND ma_sp IS NOT NULL', [$orderId]) as $it) {
        db_exec('UPDATE san_pham SET ton_kho = ton_kho + ? WHERE ma_sp = ?', [$it['so_luong'], $it['ma_sp']]);
    }
}

/**
 * Đổi trạng thái theo ORDER_FLOW. Huỷ / trả hàng => hoàn kho (đúng 1 lần nhờ chặn trạng thái cuối).
 * @return string|null thông báo lỗi, null nếu thành công
 */
function order_change_status(int $orderId, string $new, ?string $requestStatus = null): ?string
{
    try {
        return db_transaction(function () use ($orderId, $new, $requestStatus) {
            $o = db_one('SELECT * FROM don_hang WHERE ma_dh = ? FOR UPDATE', [$orderId]);
            if (!$o) return 'Không tìm thấy đơn hàng.';
            $allowed = ORDER_FLOW[$o['trang_thai']] ?? [];
            if (!in_array($new, $allowed, true)) {
                return 'Không thể chuyển từ "' . order_status_meta($o['trang_thai'])[0] . '" sang "' . order_status_meta($new)[0] . '".';
            }
            if (in_array($new, ['da_huy', 'da_tra_hang'], true)) order_restock($orderId);

            $paid = (int) $o['da_thanh_toan'];
            if ($new === 'da_giao') $paid = 1;                       // COD thu tiền khi giao
            // Yêu cầu đang chờ: ghi nhận kết quả; nếu không khớp thì xoá trạng thái chờ
            $req = $requestStatus;
            if ($req === null) {
                $req = in_array($o['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true) ? 'khong_co' : $o['trang_thai_yeu_cau'];
            }
            db_exec('UPDATE don_hang SET trang_thai = ?, trang_thai_yeu_cau = ?, da_thanh_toan = ? WHERE ma_dh = ?', [$new, $req, $paid, $orderId]);

            if ($new === 'da_giao' && $o['ma_nd']) rank_upgrade_user((int) $o['ma_nd']);
            return null;
        });
    } catch (Throwable $ex) {
        error_log('order_change_status: ' . $ex->getMessage());
        return 'Có lỗi hệ thống khi cập nhật đơn hàng.';
    }
}

/** Khách tự huỷ khi đơn chưa giao. */
function order_user_cancel(int $orderId, int $uid): ?string
{
    $o = order_find($orderId, $uid);
    if (!$o) return 'Bạn không có quyền với đơn hàng này.';
    if (!in_array($o['trang_thai'], ['dang_cho', 'dang_xac_nhan'], true)) return 'Đơn hàng đã được giao đi, không thể tự huỷ. Hãy gửi yêu cầu huỷ.';
    return order_change_status($orderId, 'da_huy', 'da_huy');
}

/** Khách gửi yêu cầu huỷ (đang giao) hoặc trả hàng (đã giao, trong thời hạn). */
function order_request(int $orderId, int $uid, string $type, string $reason): ?string
{
    $o = order_find($orderId, $uid);
    if (!$o) return 'Bạn không có quyền với đơn hàng này.';
    if ($reason === '') return 'Vui lòng nhập lý do.';
    if (in_array($o['trang_thai_yeu_cau'], ['cho_huy', 'cho_tra_hang'], true)) return 'Đơn hàng đã có yêu cầu đang chờ xử lý.';

    if ($type === 'cancel') {
        if ($o['trang_thai'] !== 'dang_giao') return 'Chỉ có thể gửi yêu cầu huỷ khi đơn đang giao.';
        $status = 'cho_huy';
    } elseif ($type === 'return') {
        if ($o['trang_thai'] !== 'da_giao') return 'Chỉ có thể trả hàng khi đơn đã giao.';
        if (strtotime($o['ngay_cap_nhat']) < strtotime('-' . RETURN_WINDOW_DAYS . ' days')) {
            return 'Đã quá ' . RETURN_WINDOW_DAYS . ' ngày kể từ khi nhận hàng, không thể trả hàng.';
        }
        $status = 'cho_tra_hang';
    } else {
        return 'Yêu cầu không hợp lệ.';
    }
    db_exec('UPDATE don_hang SET trang_thai_yeu_cau = ?, ly_do_huy_tra = ? WHERE ma_dh = ?', [$status, mb_substr($reason, 0, 1000), $orderId]);
    return null;
}

/** Admin duyệt / từ chối yêu cầu của khách. */
function order_resolve_request(int $orderId, bool $approve): ?string
{
    $o = order_find($orderId);
    if (!$o) return 'Không tìm thấy đơn hàng.';
    $req = $o['trang_thai_yeu_cau'];
    if (!in_array($req, ['cho_huy', 'cho_tra_hang'], true)) return 'Đơn hàng không có yêu cầu nào đang chờ.';

    if (!$approve) {
        db_exec('UPDATE don_hang SET trang_thai_yeu_cau = ? WHERE ma_dh = ?', [$req === 'cho_huy' ? 'tu_choi_huy' : 'tu_choi_tra_hang', $orderId]);
        return null;
    }
    return $req === 'cho_huy'
        ? order_change_status($orderId, 'da_huy', 'da_huy')
        : order_change_status($orderId, 'da_tra_hang', 'da_tra_hang');
}
