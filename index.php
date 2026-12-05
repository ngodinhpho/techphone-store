<?php
require_once __DIR__ . '/app/bootstrap.php';

$flash      = products_simple('sp.la_flash_sale = 1 AND sp.ton_kho > 0', [], 'sp.giam_gia_flash_sale DESC, sp.ma_sp DESC', 4);
$newPhones  = products_simple("dm.loai = 'dien_thoai' AND sp.la_hang_moi = 1", [], 'sp.ngay_tao DESC, sp.ma_sp DESC', 8);
$accessories = products_simple("dm.loai = 'phu_kien'", [], 'sp.ngay_tao DESC, sp.ma_sp DESC', 4);
$reviews = db_all('SELECT d.diem_xep_hang, d.binh_luan, d.ngay_tao, u.ten AS ten_nd, s.ten AS ten_sp, s.ma_sp
                     FROM danh_gia d JOIN nguoi_dung u ON u.ma_nd = d.ma_nd JOIN san_pham s ON s.ma_sp = d.ma_sp
                    WHERE d.diem_xep_hang >= 4 AND CHAR_LENGTH(d.binh_luan) >= 10 ORDER BY d.ngay_tao DESC LIMIT 3');

$page_title = cfg('app.name');
$active = 'home';
require ROOT_PATH . '/views/layout/header.php';
?>

<section class="hero">
  <div class="container">
    <div>
      <h1>Chọn đúng điện thoại,<br>trả đúng giá.</h1>
      <p class="lead">Điện thoại và phụ kiện chính hãng, giá niêm yết rõ ràng, bảo hành đầy đủ và giao nhanh toàn quốc.</p>
      <div class="d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-primary btn-lg" href="<?= url('products.php?type=phone') ?>">Xem điện thoại</a>
        <a class="btn btn-outline-light btn-lg" href="<?= url('products.php?flash=1') ?>"><i class="fa-solid fa-bolt me-1 text-warning"></i>Săn Flash Sale</a>
      </div>
      <div class="perks">
        <span><i class="fa-solid fa-shield-halved"></i>Bảo hành chính hãng</span>
        <span><i class="fa-solid fa-truck-fast"></i>Giao hàng toàn quốc</span>
        <span><i class="fa-solid fa-rotate-left"></i>Đổi trả trong <?= RETURN_WINDOW_DAYS ?> ngày</span>
      </div>
    </div>
    <img class="hero-img" src="<?= asset('img/xiaomi-17-new.png') ?>" alt="Dòng điện thoại Xiaomi mới">
  </div>
</section>

<div class="brand-strip"><div class="container"><div class="chips" aria-label="Hãng điện thoại">
  <?php foreach (categories_all('dien_thoai') as $c): ?>
    <a href="<?= url('products.php?category[]=' . $c['ma_dm']) ?>"><?= e($c['ten']) ?></a>
  <?php endforeach; ?>
</div></div></div>

<?php if ($flash): ?>
<section class="container pt-5">
  <div class="flash-band">
    <div class="flash-head">
      <h2><i class="fa-solid fa-bolt me-2"></i>Flash Sale</h2>
      <div class="countdown" id="countdown" aria-label="Thời gian còn lại"></div>
      <a class="link-more" href="<?= url('products.php?flash=1') ?>">Xem tất cả <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3 row-cols-2 row-cols-lg-4">
      <?php foreach ($flash as $p): ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section pb-0">
  <div class="container">
    <div class="section-head">
      <div><h2>Điện thoại mới về</h2><p>Các mẫu máy chính hãng vừa lên kệ.</p></div>
      <a class="link-more" href="<?= url('products.php?type=phone&condition=new') ?>">Xem tất cả</a>
    </div>
    <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-xl-4">
      <?php foreach ($newPhones as $p): ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pb-0">
  <div class="container">
    <div class="section-head">
      <div><h2>Phụ kiện</h2><p>Sạc, cáp, ốp lưng, tai nghe cho mọi dòng máy.</p></div>
      <a class="link-more" href="<?= url('products.php?type=accessory') ?>">Xem tất cả</a>
    </div>
    <div class="row g-3 row-cols-2 row-cols-lg-4">
      <?php foreach ($accessories as $p): ?><div class="col"><?php include ROOT_PATH . '/views/partials/product-card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pb-0">
  <div class="container"><div class="trust">
    <div class="item"><i class="fa-solid fa-shield-halved"></i><div><strong>Hàng chính hãng</strong><span>Nguồn gốc rõ ràng, có tem bảo hành</span></div></div>
    <div class="item"><i class="fa-solid fa-truck-fast"></i><div><strong>Giao hàng nhanh</strong><span>Toàn quốc, kiểm tra khi nhận</span></div></div>
    <div class="item"><i class="fa-solid fa-rotate-left"></i><div><strong>Đổi trả <?= RETURN_WINDOW_DAYS ?> ngày</strong><span>Hỗ trợ khi sản phẩm có lỗi</span></div></div>
    <div class="item"><i class="fa-solid fa-medal"></i><div><strong>Ưu đãi thành viên</strong><span>Giảm đến <?= max(array_column(cfg('ranks'), 'discount')) ?>% theo hạng</span></div></div>
  </div></div>
</section>

<?php if ($reviews): ?>
<section class="section pb-0">
  <div class="container">
    <div class="section-head"><div><h2>Khách hàng nói gì</h2><p>Đánh giá thật từ người đã mua.</p></div></div>
    <div class="row g-3">
      <?php foreach ($reviews as $r): ?>
        <div class="col-md-4"><div class="card h-100 p-4">
          <?= stars((float) $r['diem_xep_hang']) ?>
          <p class="mt-2 mb-3">“<?= e(str_limit($r['binh_luan'], 160)) ?>”</p>
          <div class="mt-auto d-flex align-items-center gap-2">
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($r['ten_nd'], 0, 1))) ?></span>
            <div class="lh-sm"><strong><?= e($r['ten_nd']) ?></strong><br>
              <a class="small text-muted" href="<?= url('product.php?id=' . $r['ma_sp']) ?>"><?= e(str_limit($r['ten_sp'], 38)) ?></a></div>
          </div>
        </div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="contact">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-5">
        <h2>Liên hệ với chúng tôi</h2>
        <p class="text-muted">Cần tư vấn chọn máy hoặc hỗ trợ đơn hàng? Gửi tin nhắn, chúng tôi phản hồi qua email.</p>
        <ul class="list-unstyled d-grid gap-3 mt-4">
          <li class="d-flex gap-3"><span class="avatar"><i class="fa-solid fa-location-dot"></i></span><div><strong>Địa chỉ</strong><br><span class="text-muted"><?= e(cfg('shop.address')) ?></span></div></li>
          <li class="d-flex gap-3"><span class="avatar"><i class="fa-solid fa-phone"></i></span><div><strong>Hotline</strong><br><span class="text-muted"><?= e(cfg('shop.phone')) ?></span></div></li>
          <li class="d-flex gap-3"><span class="avatar"><i class="fa-regular fa-envelope"></i></span><div><strong>Email</strong><br><span class="text-muted"><?= e(cfg('shop.email')) ?></span></div></li>
        </ul>
      </div>
      <div class="col-lg-7">
        <form class="card p-4" action="<?= url('actions/contact.php') ?>" method="post" novalidate>
          <?= csrf_field() ?>
          <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="c_name">Họ và tên</label>
              <input class="form-control" id="c_name" name="name" required maxlength="100" value="<?= e(old('contact_name', current_user()['ten'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="c_email">Email</label>
              <input class="form-control" id="c_email" type="email" name="email" required value="<?= e(old('contact_email', current_user()['email'] ?? '')) ?>"></div>
            <div class="col-12"><label class="form-label" for="c_msg">Nội dung</label>
              <textarea class="form-control" id="c_msg" name="message" rows="5" required minlength="10" maxlength="2000" placeholder="Bạn cần hỗ trợ điều gì?"><?= e(old('contact_message')) ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary"><i class="fa-regular fa-paper-plane me-1"></i>Gửi tin nhắn</button></div>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
<?php clear_old(); require ROOT_PATH . '/views/layout/footer.php';
