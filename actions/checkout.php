<?php
require_once __DIR__ . '/../app/bootstrap.php';
$user = require_login('Vui lòng đăng nhập để thanh toán.');
require_post();

$mode = input('mode') === 'buynow' ? 'buy_now' : 'cart';
$back = $mode === 'buy_now' ? 'checkout.php?mode=buynow' : 'checkout.php';

$info = [
    'name'    => (string) input('name'),
    'email'   => mb_strtolower((string) input('email')),
    'phone'   => (string) input('phone'),
    'address' => (string) input('address'),
    'notes'   => mb_substr((string) input('notes'), 0, 500),
];
$payment = (string) input('payment_method', 'cod');
remember_input($info + ['payment_method' => $payment]);

$error = null;
if (mb_strlen($info['name']) < 2) $error = 'Vui lòng nhập họ tên người nhận.';
elseif (!filter_var($info['email'], FILTER_VALIDATE_EMAIL)) $error = 'Email không hợp lệ.';
elseif (!valid_phone($info['phone'])) $error = 'Số điện thoại không hợp lệ (10–11 số, bắt đầu bằng 0).';
elseif (mb_strlen($info['address']) < 8) $error = 'Vui lòng nhập địa chỉ giao hàng đầy đủ.';
if ($error) { flash('danger', $error); redirect($back); }

$lines = cart_lines($mode);
if (!$lines) { flash('warning', 'Không có sản phẩm nào để thanh toán.'); redirect('cart.php'); }
if ($errs = cart_stock_errors($lines)) { flash('danger', implode(' ', $errs)); redirect('cart.php'); }

try {
    $orderId = order_create($user, $lines, $info, $payment);
} catch (RuntimeException $ex) {
    flash('danger', $ex->getMessage());
    redirect('cart.php');
} catch (Throwable $ex) {
    error_log('order_create: ' . $ex->getMessage());
    flash('danger', 'Không thể tạo đơn hàng lúc này. Vui lòng thử lại.');
    redirect($back);
}

// Lưu vào sổ địa chỉ nếu khách chọn
if (input('save_address')) {
    $exists = db_val('SELECT COUNT(*) FROM dia_chi WHERE ma_nd = ? AND dia_chi = ?', [$user['ma_nd'], $info['address']]);
    if (!$exists) {
        $isFirst = !db_val('SELECT COUNT(*) FROM dia_chi WHERE ma_nd = ?', [$user['ma_nd']]);
        db_insert('INSERT INTO dia_chi (ma_nd, ten_nguoi_nhan, so_dien_thoai, dia_chi, mac_dinh) VALUES (?,?,?,?,?)',
            [$user['ma_nd'], $info['name'], $info['phone'], $info['address'], $isFirst ? 1 : 0]);
    }
}
if (!$user['so_dien_thoai']) db_exec('UPDATE nguoi_dung SET so_dien_thoai = ? WHERE ma_nd = ?', [$info['phone'], $user['ma_nd']]);

cart_clear($mode);
clear_old();

// Email xác nhận (ghi log nếu chưa cấu hình SMTP)
$total = (int) db_val('SELECT tong_tien FROM don_hang WHERE ma_dh = ?', [$orderId]);
mail_send($info['email'], $info['name'], "Xác nhận đơn hàng #$orderId — " . cfg('app.name'), mail_layout("Đặt hàng thành công #$orderId",
    '<p>Cảm ơn <strong>' . e($info['name']) . '</strong> đã mua hàng tại ' . e(cfg('app.name')) . '.</p>'
    . '<p>Tổng thanh toán: <strong style="color:#e5383b">' . e(money($total)) . '</strong><br>Hình thức: ' . e(payment_label($payment)) . '</p>'
    . '<p>Chúng tôi sẽ liên hệ xác nhận đơn trong thời gian sớm nhất.</p>'));

if ($payment === 'bank_transfer') redirect('bank-transfer.php?id=' . $orderId);
flash('success', 'Đặt hàng thành công! Cảm ơn bạn đã mua sắm.');
redirect('order.php?id=' . $orderId . '&new=1');
