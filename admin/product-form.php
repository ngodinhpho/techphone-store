<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$p = null;
if ($id) { $p = product_find($id); if (!$p) abort(404, 'Không tìm thấy sản phẩm.'); }
$old = $_SESSION['old'] ?? [];
$v = fn($k, $d = '') => $old[$k] ?? ($p[$k] ?? $d);
$flashOn = (int) ($old['la_flash_sale'] ?? $p['la_flash_sale'] ?? 0);

$page_title = $p ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
$admin_active = 'products';
require ROOT_PATH . '/views/admin/header.php';
?>
<form id="productForm" action="<?= url('actions/admin/product.php') ?>" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="product_id" value="<?= $id ?>">
  <input type="hidden" name="removed_images" id="removedImages" value="">
  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card p-4 mb-4">
        <h5 class="mb-3">Thông tin cơ bản</h5>
        <div class="row g-3">
          <div class="col-12"><label class="form-label" for="ten">Tên sản phẩm *</label><input class="form-control" id="ten" name="ten" required maxlength="255" value="<?= e($v('ten')) ?>"></div>
          <div class="col-md-6"><label class="form-label" for="ma_dm">Danh mục *</label>
            <select class="form-select" id="ma_dm" name="ma_dm" required><option value="">— Chọn danh mục —</option>
              <?php foreach (['dien_thoai' => 'Điện thoại', 'phu_kien' => 'Phụ kiện'] as $type => $label): ?>
                <optgroup label="<?= $label ?>"><?php foreach (categories_all($type) as $c): ?><option value="<?= $c['ma_dm'] ?>" <?= (int) $v('ma_dm') === (int) $c['ma_dm'] ? 'selected' : '' ?>><?= e($c['ten']) ?></option><?php endforeach; ?></optgroup>
              <?php endforeach; ?></select></div>
          <div class="col-md-6"><div class="form-label">Tình trạng</div>
            <div class="chip-group"><input type="radio" name="la_hang_moi" value="1" id="new1" <?= (int) $v('la_hang_moi', 1) === 1 ? 'checked' : '' ?>><label for="new1">Máy mới</label>
              <input type="radio" name="la_hang_moi" value="0" id="new0" <?= (int) $v('la_hang_moi', 1) === 0 ? 'checked' : '' ?>><label for="new0">Máy cũ</label></div></div>
          <div class="col-12"><label class="form-label" for="mo_ta">Mô tả ngắn *</label><textarea class="form-control" id="mo_ta" name="mo_ta" rows="3" required><?= e($v('mo_ta')) ?></textarea></div>
        </div>
      </div>

      <div class="card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Thông số kỹ thuật</h5><button type="button" class="btn btn-sm btn-outline-primary" id="addSpecGroup"><i class="fa-solid fa-plus me-1"></i>Thêm nhóm</button></div>
        <div id="specEditor"><div id="specBlocks"></div><input type="hidden" name="chi_tiet_ky_thuat" id="specJson" value="<?= e($v('chi_tiet_ky_thuat', '{}')) ?>"></div>
        <div class="form-text">Nhóm gợi ý: Màn hình, Camera, Hệ điều hành & CPU, Bộ nhớ & Lưu trữ (có thuộc tính “RAM”, “Dung lượng lưu trữ” để bộ lọc hoạt động), Kết nối, Pin & Sạc.</div>
      </div>

      <div class="card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-1"><h5 class="mb-0">Phiên bản (màu / dung lượng)</h5><button type="button" class="btn btn-sm btn-outline-primary" id="addVariant"><i class="fa-solid fa-plus me-1"></i>Thêm phiên bản</button></div>
        <p class="text-muted small">Để trống nếu sản phẩm chỉ có một phiên bản. Khi có phiên bản, khách phải chọn và giá lấy theo từng phiên bản.</p>
        <div id="variantRows"></div><input type="hidden" name="bien_the" id="variantJson" value="<?= e($v('bien_the', '[]')) ?>">
      </div>

      <div class="card p-4">
        <h5 class="mb-2">Bài viết đánh giá / giới thiệu</h5>
        <p class="text-muted small">Hỗ trợ HTML cơ bản (đoạn văn, tiêu đề, danh sách, ảnh, bảng). Mã script sẽ tự động bị loại bỏ khi hiển thị.</p>
        <textarea class="form-control font-monospace" name="noi_dung_bai_viet" rows="9"><?= e($v('noi_dung_bai_viet')) ?></textarea>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card p-4 mb-4">
        <h5 class="mb-3">Giá & kho</h5>
        <div class="mb-3"><label class="form-label" for="gia_goc">Giá niêm yết (₫)</label><input class="form-control" type="number" min="0" step="1000" id="gia_goc" name="gia_goc" value="<?= e($v('gia_goc') !== null && $v('gia_goc') !== '' ? (int) $v('gia_goc') : '') ?>"><div class="form-text">Hiển thị dạng gạch ngang nếu cao hơn giá bán.</div></div>
        <div class="mb-3"><label class="form-label" for="gia_ban">Giá bán (₫) *</label><input class="form-control" type="number" min="0" step="1000" id="gia_ban" name="gia_ban" value="<?= $v('gia_ban') !== '' ? (int) $v('gia_ban') : '' ?>"><div class="form-text">Khi bật Flash sale, giá bán tự tính từ giá niêm yết.</div></div>
        <div class="mb-3"><label class="form-label" for="ton_kho">Tồn kho *</label><input class="form-control" type="number" min="0" id="ton_kho" name="ton_kho" required value="<?= (int) $v('ton_kho', 0) ?>"></div>
        <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="flashToggle" name="la_flash_sale" value="1" <?= $flashOn ? 'checked' : '' ?>><label class="form-check-label" for="flashToggle">Đang Flash sale</label></div>
        <div class="row"><div class="col-md-4 w-100"><label class="form-label" for="flashPct">% giảm giá Flash sale</label><input class="form-control" type="number" min="1" max="90" step="1" id="flashPct" name="giam_gia_flash_sale" value="<?= e($v('giam_gia_flash_sale') !== null && $v('giam_gia_flash_sale') !== '' ? (int) $v('giam_gia_flash_sale') : '') ?>"></div></div>
      </div>

      <div class="card p-4">
        <h5 class="mb-3">Hình ảnh</h5>
        <?php if ($p && $p['images']): ?>
          <div class="form-label">Ảnh hiện có <small class="text-muted fw-normal">(chọn ảnh đại diện)</small></div>
          <div class="d-flex flex-wrap gap-3 mb-3">
            <?php foreach ($p['images'] as $i => $path): ?>
              <div class="img-tile <?= $path === $p['anh_dai_dien'] ? 'cover' : '' ?>" data-path="<?= e($path) ?>">
                <img src="<?= e(img($path)) ?>" alt=""><button type="button" class="rm" aria-label="Xoá ảnh"><i class="fa-solid fa-xmark"></i></button>
                <label class="d-block text-center small mt-1"><input type="radio" name="cover" value="<?= e($path) ?>" <?= $path === $p['anh_dai_dien'] ? 'checked' : '' ?>> Đại diện</label>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <label class="form-label" for="newImages"><?= $p ? 'Thêm ảnh mới' : 'Tải ảnh lên' ?><?= $p ? '' : ' *' ?></label>
        <input class="form-control" type="file" id="newImages" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
        <div class="form-text">JPG, PNG, WebP, GIF · tối đa 5 MB/ảnh. Ảnh đầu tiên sẽ là ảnh đại diện nếu chưa có.</div>
        <div class="d-flex flex-wrap gap-3 mt-3" id="newPreview"></div>
      </div>

      <div class="d-grid gap-2 mt-4">
        <button class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk me-1"></i>Lưu sản phẩm</button>
        <a class="btn btn-outline-secondary" href="<?= url('admin/products.php') ?>">Huỷ</a>
      </div>
    </div>
  </div>
</form>
<?php clear_old(); require ROOT_PATH . '/views/admin/footer.php';
