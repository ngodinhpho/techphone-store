<?php
require_once __DIR__ . '/../../app/bootstrap.php';
$me = require_admin();
require_post();

$action = input('action');
$id = (int) input('user_id');
$target = db_one('SELECT ma_nd, ten, vai_tro FROM nguoi_dung WHERE ma_nd = ?', [$id]);
if (!$target) { flash('danger', 'Không tìm thấy tài khoản.'); redirect('admin/customers.php'); }
$isSelf = $id === (int) $me['ma_nd'];
$adminCount = (int) db_val("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = 'admin'");

switch ($action) {
    case 'rank': {
        $rank = (string) input('rank');
        if ($rank !== '' && !isset(cfg('ranks')[$rank])) { flash('danger', 'Hạng không hợp lệ.'); redirect_back('admin/customers.php'); }
        db_exec('UPDATE nguoi_dung SET hang_thanh_vien = ? WHERE ma_nd = ?', [$rank ?: null, $id]);
        flash('success', 'Đã cập nhật hạng thành viên của ' . $target['ten'] . '.');
        redirect_back('admin/customers.php');
    }
    case 'password': {
        $new = (string) ($_POST['new_password'] ?? '');
        if ($e = password_error($new)) { flash('danger', $e); redirect('admin/customers.php'); }
        if ($new !== ($_POST['confirm_password'] ?? '')) { flash('danger', 'Mật khẩu xác nhận không khớp.'); redirect('admin/customers.php'); }
        db_exec('UPDATE nguoi_dung SET mat_khau = ?, token_khoi_phuc = NULL, token_het_han = NULL WHERE ma_nd = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        flash('success', 'Đã đặt lại mật khẩu cho ' . $target['ten'] . '.');
        redirect_back('admin/customers.php');
    }
    case 'role': {
        $role = input('role') === 'admin' ? 'admin' : 'user';
        if ($isSelf) { flash('danger', 'Bạn không thể tự thay đổi quyền của chính mình.'); redirect('admin/customers.php'); }
        if ($role === 'user' && $target['vai_tro'] === 'admin' && $adminCount <= 1) { flash('danger', 'Phải còn ít nhất một quản trị viên.'); redirect('admin/customers.php'); }
        db_exec('UPDATE nguoi_dung SET vai_tro = ? WHERE ma_nd = ?', [$role, $id]);
        flash('success', 'Đã cập nhật vai trò của ' . $target['ten'] . '.');
        redirect_back('admin/customers.php');
    }
    case 'delete': {
        if ($isSelf) { flash('danger', 'Bạn không thể xoá chính mình.'); redirect('admin/customers.php'); }
        if ($target['vai_tro'] === 'admin' && $adminCount <= 1) { flash('danger', 'Không thể xoá quản trị viên cuối cùng.'); redirect('admin/customers.php'); }
        db_exec('DELETE FROM nguoi_dung WHERE ma_nd = ?', [$id]);
        flash('success', 'Đã xoá tài khoản ' . $target['ten'] . '.');
        redirect_back('admin/customers.php');
    }
    default: abort(404);
}
