<?php
require_once __DIR__ . '/../app/bootstrap.php';
$user = require_login();
require_post();

$action = input('action');

switch ($action) {
    case 'profile': {
        $name = (string) input('name');
        $phone = (string) input('phone');
        if (mb_strlen($name) < 2) { flash('danger', 'Họ tên phải có ít nhất 2 ký tự.'); redirect('account.php'); }
        if ($phone !== '' && !valid_phone($phone)) { flash('danger', 'Số điện thoại không hợp lệ.'); redirect('account.php'); }
        db_exec('UPDATE nguoi_dung SET ten = ?, so_dien_thoai = ? WHERE ma_nd = ?', [$name, $phone ?: null, $user['ma_nd']]);
        flash('success', 'Đã cập nhật thông tin cá nhân.');
        redirect('account.php');
    }

    case 'password': {
        $row = db_one('SELECT mat_khau FROM nguoi_dung WHERE ma_nd = ?', [$user['ma_nd']]);
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $row['mat_khau'])) $err = 'Mật khẩu hiện tại không đúng.';
        elseif ($e = password_error($new)) $err = $e;
        elseif ($new !== ($_POST['confirm_password'] ?? '')) $err = 'Mật khẩu xác nhận không khớp.';
        else $err = null;
        if ($err) { flash('danger', $err); redirect('account.php?tab=password'); }
        db_exec('UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nd = ?', [password_hash($new, PASSWORD_DEFAULT), $user['ma_nd']]);
        flash('success', 'Đổi mật khẩu thành công.');
        redirect('account.php?tab=password');
    }

    case 'address_save': {
        $id = (int) input('address_id');
        $f = ['name' => (string) input('name'), 'phone' => (string) input('phone'), 'address' => (string) input('address')];
        if ($f['name'] === '' || $f['address'] === '' || !valid_phone($f['phone'])) {
            flash('danger', 'Vui lòng nhập đủ họ tên, số điện thoại hợp lệ và địa chỉ.');
            redirect('account.php?tab=addresses');
        }
        $default = input('is_default') ? 1 : 0;
        if (!db_val('SELECT COUNT(*) FROM dia_chi WHERE ma_nd = ?', [$user['ma_nd']])) $default = 1;
        if ($default) db_exec('UPDATE dia_chi SET mac_dinh = 0 WHERE ma_nd = ?', [$user['ma_nd']]);
        if ($id > 0) {
            db_exec('UPDATE dia_chi SET ten_nguoi_nhan = ?, so_dien_thoai = ?, dia_chi = ?, mac_dinh = IF(?=1,1,mac_dinh) WHERE ma_dc = ? AND ma_nd = ?',
                [$f['name'], $f['phone'], $f['address'], $default, $id, $user['ma_nd']]);
        } else {
            db_insert('INSERT INTO dia_chi (ma_nd, ten_nguoi_nhan, so_dien_thoai, dia_chi, mac_dinh) VALUES (?,?,?,?,?)',
                [$user['ma_nd'], $f['name'], $f['phone'], $f['address'], $default]);
        }
        flash('success', 'Đã lưu địa chỉ giao hàng.');
        redirect('account.php?tab=addresses');
    }

    case 'address_default': {
        $id = (int) input('address_id');
        if (db_val('SELECT COUNT(*) FROM dia_chi WHERE ma_dc = ? AND ma_nd = ?', [$id, $user['ma_nd']])) {
            db_exec('UPDATE dia_chi SET mac_dinh = (ma_dc = ?) WHERE ma_nd = ?', [$id, $user['ma_nd']]);
            flash('success', 'Đã đặt làm địa chỉ mặc định.');
        }
        redirect('account.php?tab=addresses');
    }

    case 'address_delete': {
        $id = (int) input('address_id');
        db_exec('DELETE FROM dia_chi WHERE ma_dc = ? AND ma_nd = ?', [$id, $user['ma_nd']]);
        // nếu đã xoá địa chỉ mặc định thì chọn lại 1 địa chỉ còn lại
        if (!db_val('SELECT COUNT(*) FROM dia_chi WHERE ma_nd = ? AND mac_dinh = 1', [$user['ma_nd']])) {
            db_exec('UPDATE dia_chi SET mac_dinh = 1 WHERE ma_nd = ? ORDER BY ma_dc LIMIT 1', [$user['ma_nd']]);
        }
        flash('success', 'Đã xoá địa chỉ.');
        redirect('account.php?tab=addresses');
    }

    default:
        abort(404);
}
