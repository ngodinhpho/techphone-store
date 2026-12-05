<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();
require_post();

$action = input('action');
$id = (int) input('category_id');

switch ($action) {
    case 'save': {
        $name = (string) input('name');
        $type = input('type') === 'phu_kien' ? 'phu_kien' : 'dien_thoai';
        $desc = (string) input('desc');
        if ($name === '' || mb_strlen($name) > 100) { flash('danger', 'Tên danh mục không hợp lệ.'); redirect('admin/categories.php'); }
        $dup = db_val('SELECT COUNT(*) FROM danh_muc WHERE ten = ? AND ma_dm <> ?', [$name, $id]);
        if ($dup) { flash('danger', 'Tên danh mục đã tồn tại.'); redirect('admin/categories.php'); }
        if ($id) {
            db_exec('UPDATE danh_muc SET ten = ?, loai = ?, mo_ta = ? WHERE ma_dm = ?', [$name, $type, $desc ?: null, $id]);
            flash('success', 'Đã cập nhật danh mục.');
        } else {
            db_insert('INSERT INTO danh_muc (ten, loai, mo_ta) VALUES (?,?,?)', [$name, $type, $desc ?: null]);
            flash('success', 'Đã thêm danh mục.');
        }
        redirect('admin/categories.php');
    }
    case 'delete': {
        if (db_val('SELECT COUNT(*) FROM san_pham WHERE ma_dm = ?', [$id])) { flash('danger', 'Không thể xoá danh mục đang có sản phẩm.'); redirect('admin/categories.php'); }
        db_exec('DELETE FROM danh_muc WHERE ma_dm = ?', [$id]);
        flash('success', 'Đã xoá danh mục.');
        redirect('admin/categories.php');
    }
    default: abort(404);
}
