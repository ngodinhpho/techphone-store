<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();
require_post();

$action = input('action');
$id = (int) input('order_id');
$back = 'admin/order-detail.php?id=' . $id;

switch ($action) {
    case 'status': {
        $err = order_change_status($id, (string) input('new_status'));
        flash($err ? 'danger' : 'success', $err ?: "Đã cập nhật trạng thái đơn hàng #$id.");
        redirect_back($back);
    }
    case 'toggle_paid': {
        $o = order_find($id);
        if (!$o) abort(404);
        db_exec('UPDATE don_hang SET da_thanh_toan = 1 - da_thanh_toan WHERE ma_dh = ?', [$id]);
        flash('success', 'Đã cập nhật trạng thái thanh toán.');
        redirect($back);
    }
    case 'request_approve':
    case 'request_deny': {
        $err = order_resolve_request($id, $action === 'request_approve');
        flash($err ? 'danger' : 'success', $err ?: ($action === 'request_approve' ? 'Đã chấp nhận yêu cầu.' : 'Đã từ chối yêu cầu.'));
        redirect($back);
    }
    default: abort(404);
}
