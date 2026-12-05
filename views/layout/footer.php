</main>

<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <a class="brand mb-3 d-inline-flex" href="<?= url('index.php') ?>">
          <img class="logo-mark" src="<?= asset('img/logo-web.png') ?>" alt="">
          <img class="word" src="<?= asset('img/name-website.png') ?>" alt="Tech Phone">
        </a>
        <p class="mb-3">Cửa hàng điện thoại và phụ kiện chính hãng. Giá minh bạch, bảo hành rõ ràng, giao hàng toàn quốc.</p>
        <p class="mb-1"><i class="fa-solid fa-location-dot me-2"></i><?= e(cfg('shop.address')) ?></p>
        <p class="mb-1"><i class="fa-solid fa-phone me-2"></i><?= e(cfg('shop.phone')) ?></p>
        <p class="mb-0"><i class="fa-regular fa-envelope me-2"></i><?= e(cfg('shop.email')) ?></p>
      </div>
      <div class="col-6 col-lg-2 offset-lg-1">
        <h6>Mua sắm</h6>
        <ul>
          <li><a href="<?= url('products.php?type=phone') ?>">Điện thoại</a></li>
          <li><a href="<?= url('products.php?type=accessory') ?>">Phụ kiện</a></li>
          <li><a href="<?= url('products.php?flash=1') ?>">Flash Sale</a></li>
          <li><a href="<?= url('compare.php') ?>">So sánh sản phẩm</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Hỗ trợ</h6>
        <ul>
          <li><a href="<?= url('policy.php?page=shipping') ?>">Chính sách vận chuyển</a></li>
          <li><a href="<?= url('policy.php?page=privacy') ?>">Chính sách bảo mật</a></li>
          <li><a href="<?= url('policy.php?page=terms') ?>">Điều khoản dịch vụ</a></li>
          <li><a href="<?= url('index.php#contact') ?>">Liên hệ</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6>Tài khoản</h6>
        <ul>
          <li><a href="<?= url('account.php') ?>">Thông tin cá nhân</a></li>
          <li><a href="<?= url('account.php?tab=orders') ?>">Đơn hàng của tôi</a></li>
          <li><a href="<?= url('cart.php') ?>">Giỏ hàng</a></li>
        </ul>
      </div>
    </div>
    <div class="sub d-flex flex-wrap justify-content-between gap-2">
      <span>&copy; <?= date('Y') ?> <?= e(cfg('app.name')) ?>. Đồ án môn Quản lý dự án hệ thống thông tin.</span>
      <span>Thanh toán: COD · Chuyển khoản ngân hàng</span>
    </div>
  </div>
</footer>

<button class="to-top" id="toTop" type="button" aria-label="Lên đầu trang"><i class="fa-solid fa-arrow-up"></i></button>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?= $extra_scripts ?? '' ?>
</body>
</html>
