<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_admin();

$q = trim((string) ($_GET['q'] ?? ''));
$rows = db_all('SELECT dm.*, (SELECT COUNT(*) FROM san_pham sp WHERE sp.ma_dm = dm.ma_dm) AS so_sp FROM danh_muc dm'
    . ($q !== '' ? ' WHERE dm.ten LIKE ?' : '') . ' ORDER BY dm.loai, dm.ten', $q !== '' ? ['%' . $q . '%'] : []);

$page_title = 'Danh mục';
$admin_active = 'categories';
require ROOT_PATH . '/views/admin/header.php';
?>
<div class="toolbar">
  <form class="d-flex gap-2" method="get"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm danh mục…"><button class="btn btn-outline-primary"><i class="fa-solid fa-magnifying-glass"></i></button></form>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-edit=""><i class="fa-solid fa-plus me-1"></i>Thêm danh mục</button>
</div>
<div class="card"><div class="table-responsive"><table class="table table-tp">
  <thead><tr><th>Tên</th><th>Loại</th><th>Mô tả</th><th>Số sản phẩm</th><th class="text-end">Thao tác</th></tr></thead><tbody>
  <?php foreach ($rows as $c): ?><tr>
    <td class="fw-semibold"><?= e($c['ten']) ?></td>
    <td><span class="badge badge-soft bg-<?= $c['loai'] === 'phu_kien' ? 'info' : 'primary' ?>"><?= $c['loai'] === 'phu_kien' ? 'Phụ kiện' : 'Điện thoại' ?></span></td>
    <td class="text-muted"><?= e(str_limit((string) $c['mo_ta'], 60)) ?: '—' ?></td>
    <td><a href="<?= url('admin/products.php?category=' . $c['ma_dm']) ?>"><?= (int) $c['so_sp'] ?></a></td>
    <td class="text-end text-nowrap">
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-edit='<?= e(json_encode(['id' => $c['ma_dm'], 'name' => $c['ten'], 'type' => $c['loai'], 'desc' => $c['mo_ta']], JSON_UNESCAPED_UNICODE)) ?>'><i class="fa-regular fa-pen-to-square"></i></button>
      <form class="d-inline" action="<?= url('actions/admin/category.php') ?>" method="post" data-confirm="Xoá danh mục “<?= e($c['ten']) ?>”?">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= $c['ma_dm'] ?>">
        <button class="btn btn-sm btn-outline-danger" <?= $c['so_sp'] ? 'disabled title="Danh mục còn sản phẩm"' : '' ?>><i class="fa-regular fa-trash-can"></i></button></form>
    </td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5"><div class="empty"><i class="fa-solid fa-layer-group"></i><h5>Chưa có danh mục</h5></div></td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="catModal" tabindex="-1" aria-labelledby="catTitle" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" style="background:var(--tp-surface)" action="<?= url('actions/admin/category.php') ?>" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="category_id" id="catId">
  <div class="modal-header"><h5 class="modal-title" id="catTitle">Danh mục</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
  <div class="modal-body d-grid gap-3">
    <div><label class="form-label" for="catName">Tên danh mục *</label><input class="form-control" id="catName" name="name" required maxlength="100"></div>
    <div><label class="form-label" for="catType">Loại *</label><select class="form-select" id="catType" name="type"><option value="dien_thoai">Điện thoại (hãng)</option><option value="phu_kien">Phụ kiện</option></select></div>
    <div><label class="form-label" for="catDesc">Mô tả</label><textarea class="form-control" id="catDesc" name="desc" rows="3"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button class="btn btn-primary">Lưu danh mục</button></div>
</form></div></div>
<?php
$extra_scripts = '<script>document.getElementById("catModal").addEventListener("show.bs.modal", e => {
  const d = e.relatedTarget?.dataset.edit ? JSON.parse(e.relatedTarget.dataset.edit) : {id: "", name: "", type: "dien_thoai", desc: ""};
  catId.value = d.id; catName.value = d.name; catType.value = d.type; catDesc.value = d.desc || "";
  catTitle.textContent = d.id ? "Sửa danh mục" : "Thêm danh mục";
});</script>';
require ROOT_PATH . '/views/admin/footer.php';
