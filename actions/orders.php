<?php
require_once __DIR__ . '/../app/bootstrap.php';
$user = require_login();
require_post();

$id = (int) input('order_id');
$action = input('action');
$to = 'order.php?id=' . $id;

switch ($action) {
    case 'cancel':
        $err = order_user_cancel($id, (int) $user['ma_nd']);
        flash($err ? 'danger' : 'success', $err ?: 'Đã huỷ đơn hàng.');
        redirect($to);

    case 'request_cancel':
    case 'request_return':
        $err = order_request($id, (int) $user['ma_nd'], $action === 'request_cancel' ? 'cancel' : 'return', (string) input('reason'));
        flash($err ? 'danger' : 'success', $err ?: 'Đã gửi yêu cầu. Chúng tôi sẽ phản hồi sớm nhất.');
        redirect($to);

    default:
        abort(404);
}
