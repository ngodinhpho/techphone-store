<?php
/**
 * Giỏ hàng lưu trong session.
 *  - 'cart'    : giỏ hàng thường
 *  - 'buy_now' : 1 dòng duy nhất cho luồng "Mua ngay" (không lẫn vào giỏ thường)
 * Mỗi dòng: ['pid'=>int, 'color'=>string, 'storage'=>string, 'qty'=>int]
 * Giá luôn được tính lại từ DB ở phía server, không tin dữ liệu từ client.
 */
declare(strict_types=1);

function cart_raw(string $mode = 'cart'): array
{
    return $_SESSION[$mode === 'buy_now' ? 'buy_now' : 'cart'] ?? [];
}

function cart_save(array $lines, string $mode = 'cart'): void
{
    $_SESSION[$mode === 'buy_now' ? 'buy_now' : 'cart'] = $lines;
}

function cart_line_key(int $pid, string $color, string $storage): string
{
    return $pid . ':' . substr(md5($color . '|' . $storage), 0, 8);
}

function cart_count(): int
{
    return (int) array_sum(array_column(cart_raw('cart'), 'qty'));
}

function cart_clear(string $mode = 'cart'): void
{
    unset($_SESSION[$mode === 'buy_now' ? 'buy_now' : 'cart']);
}

/** @return array{0:bool,1:string} [thành công?, thông báo] */
function cart_add(int $pid, string $color, string $storage, int $qty, string $mode = 'cart'): array
{
    if ($pid <= 0 || $qty <= 0) return [false, 'Dữ liệu không hợp lệ.'];
    $p = product_find($pid);
    if (!$p) return [false, 'Sản phẩm không tồn tại.'];
    if ((int) $p['ton_kho'] <= 0) return [false, 'Sản phẩm hiện đã hết hàng.'];

    if ($p['variants']) {
        if (!product_variant_match($p, $color, $storage)) {
            return [false, 'Vui lòng chọn đầy đủ phiên bản (màu sắc / dung lượng).'];
        }
    } else {
        $color = $storage = '';
    }

    $lines = $mode === 'buy_now' ? [] : cart_raw('cart');
    $key = cart_line_key($pid, $color, $storage);

    // Tồn kho tính theo sản phẩm => cộng dồn mọi biến thể của cùng sản phẩm
    $inCart = 0;
    foreach ($lines as $k => $l) if ((int) $l['pid'] === $pid && $k !== $key) $inCart += (int) $l['qty'];
    $current = (int) ($lines[$key]['qty'] ?? 0);
    $newQty = $current + $qty;
    if ($inCart + $newQty > (int) $p['ton_kho']) {
        return [false, 'Chỉ còn ' . $p['ton_kho'] . ' sản phẩm trong kho.'];
    }
    $lines[$key] = ['pid' => $pid, 'color' => $color, 'storage' => $storage, 'qty' => $newQty];
    cart_save($lines, $mode);
    return [true, $mode === 'buy_now' ? '' : 'Đã thêm sản phẩm vào giỏ hàng.'];
}

function cart_update(string $key, int $qty): array
{
    $lines = cart_raw('cart');
    if (!isset($lines[$key])) return [false, 'Sản phẩm không có trong giỏ.'];
    if ($qty <= 0) { unset($lines[$key]); cart_save($lines); return [true, 'Đã xoá sản phẩm khỏi giỏ hàng.']; }

    $pid = (int) $lines[$key]['pid'];
    $stock = (int) db_val('SELECT ton_kho FROM san_pham WHERE ma_sp = ?', [$pid]);
    $others = 0;
    foreach ($lines as $k => $l) if ((int) $l['pid'] === $pid && $k !== $key) $others += (int) $l['qty'];
    if ($qty + $others > $stock) {
        $qty = max(1, $stock - $others);
        $lines[$key]['qty'] = $qty;
        cart_save($lines);
        return [false, 'Số lượng đã được điều chỉnh theo tồn kho (' . $stock . ').'];
    }
    $lines[$key]['qty'] = $qty;
    cart_save($lines);
    return [true, 'Đã cập nhật giỏ hàng.'];
}

function cart_remove(string $key): void
{
    $lines = cart_raw('cart');
    unset($lines[$key]);
    cart_save($lines);
}

/** Danh sách dòng đã "làm giàu" thông tin sản phẩm + giá hiện hành. */
function cart_lines(string $mode = 'cart'): array
{
    $raw = cart_raw($mode);
    if (!$raw) return [];
    $ids = array_values(array_unique(array_map(fn($l) => (int) $l['pid'], $raw)));
    $rows = db_all('SELECT sp.*, dm.ten AS ten_dm, dm.loai FROM san_pham sp LEFT JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE sp.ma_sp IN (' . db_in($ids) . ')', $ids);
    $products = [];
    foreach ($rows as $r) $products[(int) $r['ma_sp']] = product_hydrate($r);

    $lines = [];
    $clean = [];
    foreach ($raw as $key => $l) {
        $p = $products[(int) $l['pid']] ?? null;
        if (!$p) continue;                       // sản phẩm đã bị xoá khỏi cửa hàng
        $unit = (float) $p['gia_ban'];
        $label = '';
        if ($p['variants']) {
            $v = product_variant_match($p, $l['color'], $l['storage']);
            if (!$v) continue;                   // biến thể không còn tồn tại
            $unit = $v['price'] > 0 ? $v['price'] : $unit;
            $label = trim($v['color'] . ($v['color'] && $v['storage'] ? ' / ' : '') . $v['storage']);
        }
        $qty = (int) $l['qty'];
        $lines[] = [
            'key' => $key, 'product' => $p, 'color' => $l['color'], 'storage' => $l['storage'],
            'label' => $label, 'unit_price' => $unit, 'qty' => $qty, 'subtotal' => $unit * $qty,
            'stock' => (int) $p['ton_kho'],
        ];
        $clean[$key] = $l;
    }
    if (count($clean) !== count($raw)) cart_save($clean, $mode);
    return $lines;
}

/** Kiểm tra tồn kho cho cả giỏ (cộng dồn theo sản phẩm). Trả về mảng lỗi. */
function cart_stock_errors(array $lines): array
{
    $need = [];
    foreach ($lines as $l) {
        $pid = (int) $l['product']['ma_sp'];
        $need[$pid]['qty'] = ($need[$pid]['qty'] ?? 0) + $l['qty'];
        $need[$pid]['stock'] = $l['stock'];
        $need[$pid]['name'] = $l['product']['ten'];
    }
    $errors = [];
    foreach ($need as $n) {
        if ($n['qty'] > $n['stock']) {
            $errors[] = $n['stock'] <= 0 ? "«{$n['name']}» đã hết hàng." : "«{$n['name']}» chỉ còn {$n['stock']} sản phẩm.";
        }
    }
    return $errors;
}

function cart_totals(array $lines, ?array $user): array
{
    $subtotal = (float) array_sum(array_column($lines, 'subtotal'));
    $percent = $user ? rank_discount_percent($user['hang_thanh_vien'] ?? null) : 0;
    $discount = (float) round($subtotal * $percent / 100);
    return ['subtotal' => $subtotal, 'percent' => $percent, 'discount' => $discount, 'total' => $subtotal - $discount];
}
