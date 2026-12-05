<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();
require_post();

const UPLOAD_DIR = ROOT_PATH . '/uploads/products/';
const UPLOAD_URL = 'uploads/products/';

/** Chỉ chấp nhận đường dẫn ảnh nằm trong uploads/products/ (chống path traversal). */
function valid_image_path(string $path): bool
{
    return str_starts_with($path, UPLOAD_URL) && !str_contains($path, '..') && basename($path) === substr($path, strlen(UPLOAD_URL));
}

/** Lưu các ảnh tải lên, trả về mảng đường dẫn tương đối. */
function save_uploaded_images(string $field, string $slugBase): array
{
    $saved = [];
    if (empty($_FILES[$field]['name'][0])) return $saved;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slugBase) ?: 'sp')), '-') ?: 'sp';
    foreach ($_FILES[$field]['tmp_name'] as $i => $tmp) {
        if ($_FILES[$field]['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES[$field]['size'][$i] > 5 * 1024 * 1024) { flash('warning', 'Ảnh “' . $_FILES[$field]['name'][$i] . '” vượt quá 5 MB nên bị bỏ qua.'); continue; }
        $ext = $allowed[$finfo->file($tmp)] ?? null;
        if (!$ext) { flash('warning', 'Tệp “' . $_FILES[$field]['name'][$i] . '” không phải ảnh hợp lệ nên bị bỏ qua.'); continue; }
        $name = mb_substr($slug, 0, 60) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($tmp, UPLOAD_DIR . $name)) $saved[] = UPLOAD_URL . $name;
    }
    return $saved;
}

/** Xoá file ảnh trên đĩa nếu không còn sản phẩm nào dùng. */
function delete_image_if_unused(string $path, int $exceptProduct): void
{
    if (!valid_image_path($path)) return;
    $used = (int) db_val('SELECT COUNT(*) FROM san_pham WHERE ma_sp <> ? AND (anh_dai_dien = ? OR danh_sach_anh LIKE ?)', [$exceptProduct, $path, '%"' . $path . '"%']);
    if (!$used && is_file(ROOT_PATH . '/' . $path)) @unlink(ROOT_PATH . '/' . $path);
}

$action = input('action');
$id = (int) input('product_id');

switch ($action) {
    case 'save': {
        $old = $id ? product_find($id) : null;
        if ($id && !$old) abort(404);
        $back = 'admin/product-form.php' . ($id ? '?id=' . $id : '');
        remember_input($_POST + []);

        $name = (string) input('ten');
        $catId = (int) input('ma_dm');
        $desc = (string) input('mo_ta');
        $stock = (int) input('ton_kho');
        $isNew = input('la_hang_moi') === '0' ? 0 : 1;
        $listPrice = input('gia_goc') !== '' ? (int) input('gia_goc') : null;
        $flashOn = input('la_flash_sale') ? 1 : 0;
        $flashPct = $flashOn ? (float) input('giam_gia_flash_sale') : null;
        $price = (int) input('gia_ban');

        $specs = json_decode((string) ($_POST['chi_tiet_ky_thuat'] ?? '{}'), true);
        $variants = json_decode((string) ($_POST['bien_the'] ?? '[]'), true);
        $specs = is_array($specs) ? $specs : [];
        $variants = is_array($variants) ? array_values(array_filter($variants, fn($x) => is_array($x) && (($x['color'] ?? '') !== '' || ($x['storage'] ?? '') !== ''))) : [];

        $err = null;
        if ($name === '' || $desc === '') $err = 'Vui lòng nhập tên và mô tả sản phẩm.';
        elseif (!category_find($catId)) $err = 'Vui lòng chọn danh mục hợp lệ.';
        elseif ($stock < 0) $err = 'Tồn kho không được âm.';
        elseif ($flashOn && (!$listPrice || $flashPct < 1 || $flashPct > 90)) $err = 'Flash sale cần có giá niêm yết và % giảm từ 1 đến 90.';
        elseif (!$flashOn && $price <= 0) $err = 'Giá bán phải lớn hơn 0.';
        elseif ($listPrice !== null && !$flashOn && $listPrice < $price) $err = 'Giá niêm yết phải lớn hơn hoặc bằng giá bán.';
        if ($err) { flash('danger', $err); redirect($back); }

        if ($flashOn) $price = (int) round($listPrice * (1 - $flashPct / 100));

        // Ảnh
        $images = $old ? $old['images'] : [];
        $removed = array_filter(explode('|', (string) input('removed_images')), 'valid_image_path');
        $images = array_values(array_diff($images, $removed));
        $images = array_merge($images, save_uploaded_images('images', $name));
        if (!$images) { flash('danger', 'Sản phẩm cần có ít nhất một hình ảnh.'); redirect($back); }
        $cover = (string) input('cover');
        if (!in_array($cover, $images, true)) $cover = $images[0];
        $gallery = array_values(array_diff($images, [$cover]));

        $data = [$name, $catId, $desc, $price, $listPrice, $stock, $cover, $isNew,
            json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($specs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            sanitize_html((string) ($_POST['noi_dung_bai_viet'] ?? '')) ?: null, $flashOn, $flashPct];

        if ($id) {
            db_exec('UPDATE san_pham SET ten=?, ma_dm=?, mo_ta=?, gia_ban=?, gia_goc=?, ton_kho=?, anh_dai_dien=?, la_hang_moi=?, danh_sach_anh=?, chi_tiet_ky_thuat=?, bien_the=?, noi_dung_bai_viet=?, la_flash_sale=?, giam_gia_flash_sale=? WHERE ma_sp=?', array_merge($data, [$id]));
            foreach ($removed as $path) delete_image_if_unused($path, $id);
            $msg = 'Đã cập nhật sản phẩm.';
        } else {
            $id = db_insert('INSERT INTO san_pham (ten, ma_dm, mo_ta, gia_ban, gia_goc, ton_kho, anh_dai_dien, la_hang_moi, danh_sach_anh, chi_tiet_ky_thuat, bien_the, noi_dung_bai_viet, la_flash_sale, giam_gia_flash_sale) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $data);
            $msg = 'Đã thêm sản phẩm mới.';
        }
        clear_old();
        flash('success', $msg);
        redirect('admin/products.php');
    }

    case 'quick_stock': {
        $stock = input('stock');
        if (!ctype_digit((string) $stock)) json_response(['ok' => false, 'message' => 'Tồn kho phải là số nguyên không âm.']);
        db_exec('UPDATE san_pham SET ton_kho = ? WHERE ma_sp = ?', [(int) $stock, $id]);
        json_response(['ok' => true, 'message' => 'Đã cập nhật tồn kho.']);
    }

    case 'delete': {
        $p = product_find($id);
        if (!$p) abort(404);
        db_exec('DELETE FROM san_pham WHERE ma_sp = ?', [$id]);   // đơn hàng cũ giữ nguyên nhờ ON DELETE SET NULL + snapshot
        foreach ($p['images'] as $path) delete_image_if_unused($path, $id);
        flash('success', 'Đã xoá sản phẩm “' . $p['ten'] . '”.');
        redirect('admin/products.php');
    }

    default:
        abort(404);
}
