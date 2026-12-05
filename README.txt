==========================================================================
 TECH PHONE  -  Website bán điện thoại & phụ kiện (PHP + MySQL)
 Đồ án môn Quản lý dự án hệ thống thông tin  -  Phiên bản nâng cấp 2.0
==========================================================================

MỤC LỤC
  1. Yêu cầu hệ thống
  2. Cài đặt nhanh trên XAMPP (5 bước)
  3. Tài khoản mặc định
  4. Cấu hình (database, email, ngân hàng)
  5. Cấu trúc thư mục
  6. Tính năng
  7. Những gì đã được nâng cấp so với bản cũ
  8. Bảng đối chiếu tên file cũ -> mới
  9. Lỗi logic / bảo mật đã sửa
 10. VIỆC BẠN CẦN LÀM NGAY (quan trọng)
 11. Xử lý sự cố thường gặp
 12. Triển khai thật (production) & hướng phát triển tiếp


--------------------------------------------------------------------------
1. YÊU CẦU HỆ THỐNG
--------------------------------------------------------------------------
  - PHP 8.0 trở lên (đã kiểm thử trên PHP 8.3), bật extension: mysqli, mbstring,
    fileinfo, dom (XAMPP mặc định đã bật).
  - MySQL 5.7+ / 8.x hoặc MariaDB 10.4+ (XAMPP mới đều đáp ứng).
  - Apache (XAMPP) hoặc PHP built-in server.
  - KHÔNG cần Internet để chạy: Bootstrap, Font Awesome, Chart.js và font chữ
    đều đã được lưu sẵn trong thư mục assets/. (Chỉ cần Internet khi gửi email thật.)


--------------------------------------------------------------------------
2. CÀI ĐẶT NHANH TRÊN XAMPP
--------------------------------------------------------------------------
  Bước 1. Giải nén và copy cả thư mục "techphone" vào:
              C:\xampp\htdocs\techphone

  Bước 2. Mở XAMPP Control Panel -> Start "Apache" và "MySQL".

  Bước 3. Tạo CSDL: mở http://localhost/phpmyadmin -> tab "Import" ->
          chọn file  database/techphone.sql  -> bấm "Import".
          (File tự tạo database tên "techphone", bảng và dữ liệu mẫu.)

  Bước 4. (Tuỳ chọn) Nếu MySQL của bạn có mật khẩu root hoặc dùng tên DB khác:
              copy  config/config.local.example.php  thành  config/config.local.php
          rồi sửa mục 'db'. Với XAMPP mặc định (user root, không mật khẩu) thì
          KHÔNG cần tạo file này.

  Bước 5. Mở trình duyệt:
              Trang khách hàng :  http://localhost/techphone/
              Trang quản trị   :  http://localhost/techphone/admin/

  Chạy nhanh không cần Apache (chỉ để thử):
              cd techphone
              php -S localhost:8080
              -> mở http://localhost:8080/


--------------------------------------------------------------------------
3. TÀI KHOẢN MẶC ĐỊNH
--------------------------------------------------------------------------
  Quản trị viên (mới tạo để thử):
      Email    : admin@techphone.vn
      Mật khẩu : Admin@123
  !! Hãy ĐỔI mật khẩu ngay (Tài khoản -> Đổi mật khẩu) hoặc xoá tài khoản này
     sau khi dùng tài khoản admin cũ của bạn.

  Các tài khoản cũ (kể cả admin cũ của bạn) được GIỮ NGUYÊN mật khẩu như trước
  vì mật khẩu vốn đã được mã hoá bcrypt. Đăng nhập bằng thông tin cũ như bình thường.


--------------------------------------------------------------------------
4. CẤU HÌNH
--------------------------------------------------------------------------
  Toàn bộ cấu hình nằm ở  config/config.php  (giá trị mặc định).
  Mọi thay đổi theo máy của bạn đặt vào  config/config.local.php  (không bị ghi
  đè khi cập nhật code, và đã nằm trong .gitignore để không lộ mật khẩu).

  4.1 Gửi email (quên mật khẩu, xác nhận đơn, trả lời liên hệ)
      Mặc định 'mail' => enabled = false: email KHÔNG gửi đi mà được ghi vào
      storage/logs/mail.log (ở chế độ debug, link đặt lại mật khẩu còn hiện
      thẳng trên màn hình để bạn thử). Muốn gửi email thật bằng Gmail:
        a) Bật xác minh 2 bước cho tài khoản Google.
        b) Tạo "Mật khẩu ứng dụng" tại https://myaccount.google.com/apppasswords
        c) Trong config.local.php:
             'mail' => [
                 'enabled'    => true,
                 'username'   => 'ban@gmail.com',
                 'password'   => 'xxxx xxxx xxxx xxxx',
                 'from_email' => 'ban@gmail.com',
             ],

  4.2 Thông tin chuyển khoản
      Sửa mục 'bank' (tên ngân hàng, số tài khoản, chủ tài khoản). Ảnh QR nằm ở
      assets/img/machuyenkhoan.jpg - thay bằng mã QR của bạn.

  4.3 Hạng thành viên
      Mục 'ranks' định nghĩa mức chi tiêu để lên hạng và % ưu đãi:
         Đồng  >= 5 triệu   giảm 1%      Bạc  >= 20 triệu  giảm 2%
         Vàng  >= 50 triệu  giảm 3%      Kim cương >= 100 triệu giảm 5%
      Chi tiêu = tổng các đơn ở trạng thái "Đã giao". Hệ thống tự nâng hạng khi
      đơn được giao; admin vẫn chỉnh tay được ở trang Khách hàng.

  4.4 Địa chỉ website
      Tự nhận diện (có thể đặt trong thư mục con bất kỳ của htdocs). Nếu cần cố
      định, đặt 'app' => ['base_url' => '/techphone'].


--------------------------------------------------------------------------
5. CẤU TRÚC THƯ MỤC
--------------------------------------------------------------------------
  techphone/
  |-- index.php, products.php, product.php, compare.php   Trang khách hàng
  |-- cart.php, checkout.php, bank-transfer.php, order.php
  |-- login.php, register.php, forgot-password.php, reset-password.php
  |-- account.php, policy.php
  |
  |-- admin/            Khu quản trị (dashboard, sản phẩm, danh mục, đơn hàng,
  |                     khách hàng, tin nhắn)
  |-- actions/          Xử lý form POST (có CSRF + kiểm tra quyền)
  |   `-- admin/        Xử lý POST của admin
  |-- api/              Endpoint JSON nhỏ (gợi ý sản phẩm để so sánh)
  |
  |-- app/              Mã lõi dùng chung
  |   |-- bootstrap.php     nạp cấu hình, session, các module
  |   |-- helpers.php       hàm tiện ích (url, e(), money(), flash, csrf, ...)
  |   |-- db.php            kết nối + hàm truy vấn prepared statement
  |   |-- auth.php          đăng nhập / phân quyền
  |   |-- mailer.php        gửi mail (PHPMailer)
  |   `-- models/           products.php, cart.php, orders.php (nghiệp vụ)
  |
  |-- views/            Giao diện dùng chung
  |   |-- layout/       header.php, footer.php (trang khách)
  |   |-- admin/        header.php, footer.php (trang quản trị)
  |   |-- partials/     product-card, pagination, breadcrumb
  |   `-- policies/     nội dung 3 trang chính sách
  |
  |-- assets/           css/, js/, fonts/, img/, vendor/ (thư viện tự host)
  |-- uploads/products/ Ảnh sản phẩm (admin tải lên được lưu ở đây)
  |-- config/           config.php + config.local.php (tự tạo)
  |-- database/         techphone.sql (IMPORT FILE NÀY), schema.sql (chỉ cấu trúc)
  |-- storage/logs/     php-error.log, mail.log
  `-- vendor/           PHPMailer

  Quy ước đặt tên: file trang dùng chữ thường, nối bằng dấu gạch ngang
  (bank-transfer.php); hàm PHP dùng snake_case; CSS theo "design token"
  (biến --tp-*) ở đầu assets/css/app.css.


--------------------------------------------------------------------------
6. TÍNH NĂNG
--------------------------------------------------------------------------
  KHÁCH HÀNG
   - Trang chủ: hero, Flash Sale (đếm ngược đến 23:59:59 hằng ngày), hàng mới,
     phụ kiện, đánh giá thật của khách, form liên hệ.
   - Danh sách sản phẩm: tìm kiếm, lọc (hãng, khoảng giá, RAM, bộ nhớ, độ phân
     giải, tình trạng, đánh giá, còn hàng), sắp xếp (mới, bán chạy, giá, giảm giá,
     đánh giá), phân trang, hiển thị bộ lọc đang áp dụng và gỡ từng bộ lọc.
   - Chi tiết sản phẩm: thư viện ảnh, chọn phiên bản (màu/dung lượng) đổi giá,
     thông số kỹ thuật, bài viết, đánh giá + phản hồi của cửa hàng, sản phẩm
     liên quan, so sánh 2 sản phẩm cùng loại (tô nổi điểm khác biệt).
   - Giỏ hàng (không cần đăng nhập mới thêm được), "Mua ngay" tách riêng khỏi giỏ.
   - Thanh toán: COD hoặc chuyển khoản (QR), chọn từ sổ địa chỉ, ưu đãi theo hạng.
   - Tài khoản: thông tin, đơn hàng, SỔ ĐỊA CHỈ (mới), đổi mật khẩu, tiến độ lên hạng.
   - Đơn hàng: tiến trình 4 bước, tự huỷ khi chưa giao, yêu cầu huỷ khi đang giao,
     yêu cầu trả hàng trong 7 ngày kể từ khi nhận.
   - Quên / đặt lại mật khẩu qua email (token dùng 1 lần, hết hạn sau 1 giờ).
   - Giao diện sáng/tối, responsive (điện thoại, máy tính bảng, máy tính).

  QUẢN TRỊ
   - Tổng quan: doanh thu tháng, đơn chờ, biểu đồ 6 tháng, trạng thái đơn, bán
     chạy, sản phẩm sắp hết hàng, đơn mới nhất.
   - Sản phẩm: lọc/tìm/phân trang, sửa nhanh tồn kho ngay trên bảng, form thêm/sửa
     có trình soạn thông số kỹ thuật, trình soạn phiên bản, tải nhiều ảnh, chọn
     ảnh đại diện, Flash Sale tự tính giá.
   - Danh mục (hãng/phụ kiện), Đơn hàng (lọc theo trạng thái, duyệt yêu cầu
     huỷ/trả, xác nhận đã thu tiền, in đơn), Khách hàng (hạng, vai trò, đặt lại mật
     khẩu, xoá), Tin nhắn liên hệ (trả lời qua email).


--------------------------------------------------------------------------
7. NHỮNG GÌ ĐÃ ĐƯỢC NÂNG CẤP
--------------------------------------------------------------------------
  GIAO DIỆN
   - Thiết kế lại toàn bộ theo một hệ thống thống nhất: màu xanh thương hiệu lấy
     từ logo, font Be Vietnam Pro (tối ưu tiếng Việt), thẻ sản phẩm đồng đều,
     khoảng cách/lề thống nhất, trạng thái trống (empty state), thông báo dạng toast.
   - Header/footer chỉ viết MỘT lần (trước đây copy-paste vào 25 file).
   - Bỏ các banner quảng cáo của bên thứ ba (Samsung Show, Reno14, laptop...) vì
     không phải chương trình của cửa hàng; thay bằng hero riêng.
  MÃ NGUỒN
   - Tách lớp: app/ (lõi) - views/ (giao diện) - actions/ (xử lý form) - admin/.
   - Gom hơn 25 file xử lý rời rạc/trùng lặp thành 12 file theo nhóm nghiệp vụ.
   - Đổi sang truy vấn prepared statement thống nhất, một hàm kết nối duy nhất.
   - Xoá file thừa: test_db.php, cookies.txt, bitnami.css, composer.phar, thư mục
     dashboard/ của XAMPP, admin_products.php (trang chết), brands.php, các file
     rỗng/trùng (cancel_order, user_order_actions, request_order_action...).
  CƠ SỞ DỮ LIỆU (xem database/techphone.sql)
   - Tên bảng/cột viết thường 100% (bản cũ viết HOA trong code nhưng thường trong
     DB nên chạy lỗi "Table doesn't exist" trên Linux/hosting).
   - Thêm khoá ngoại + chỉ mục + ràng buộc CHECK; kiểu tiền DECIMAL(15,0).
   - Bảng mới: dia_chi (sổ địa chỉ). Cột mới: danh_muc.loai, nguoi_dung.so_dien_thoai,
     don_hang.tam_tinh / giam_gia / da_thanh_toan, chi_tiet_don_hang.ten_sp /
     bien_the / anh_sp (lưu "ảnh chụp" lịch sử mua).
   - Dữ liệu cũ được GIỮ và làm sạch (xem mục 9).


--------------------------------------------------------------------------
8. BẢNG ĐỐI CHIẾU FILE CŨ -> MỚI
--------------------------------------------------------------------------
  index.php                               -> index.php
  sanpham.php                             -> products.php
  chitietsanpham.php                      -> product.php
  sosanh.php, search_compare_products.php -> compare.php, api/compare-search.php
  cart.php, cart_actions.php              -> cart.php, actions/cart.php
  thanhtoan.php, process_checkout.php,
    save_order_temp.php                   -> checkout.php, actions/checkout.php
  bank_transfer.php                       -> bank-transfer.php
  order_status.php, my_orders.php,
    cancel_order.php, user_order_actions.php,
    request_order_action.php              -> order.php, account.php?tab=orders,
                                             actions/orders.php
  login.php / login_process.php / register.php / register_process.php /
    logout.php / forgot_password*.php / reset_password*.php
                                          -> login.php, register.php,
                                             forgot-password.php, reset-password.php,
                                             actions/auth.php
  account.php, update_account_process.php,
    update_password_process.php,
    address_book.php, address_actions.php -> account.php (4 tab), actions/account.php
  submit_review.php, review_actions.php   -> actions/review.php
  contact_process.php                     -> actions/contact.php
  privacy_policy.php, shipping_policy.php,
    terms_of_service.php                  -> policy.php?page=privacy|shipping|terms
  admin.php                               -> admin/index.php
  products.php, product_form.php,
    product_actions.php,
    quick_update_stock.php                -> admin/products.php, admin/product-form.php,
                                             actions/admin/product.php
  categories.php, category_actions.php    -> admin/categories.php, actions/admin/category.php
  orders.php, order_actions.php,
    get_order_details.php,
    process_order_request.php             -> admin/orders.php, admin/order-detail.php,
                                             actions/admin/order.php
  customers.php, delete_customer.php,
    update_rank.php, update_role.php,
    admin_change_password_process.php     -> admin/customers.php, actions/admin/customer.php
  services.php, reply_message_process.php,
    delete_message.php                    -> admin/messages.php, actions/admin/message.php
  config.php                              -> app/bootstrap.php + config/config.php
  css/style.css, js/script.js             -> assets/css/app.css, assets/js/app.js
  images/                                 -> assets/img/ (logo, banner) và
                                             uploads/products/ (ảnh sản phẩm)

  Ảnh: chỉ copy 124 ảnh thực sự được CSDL dùng (4 ảnh Oppo bị thiếu ở
  images/products đã được lấy bổ sung từ images/sp). Thư mục images/sp (~53 MB ảnh gốc
  thô chưa dùng) KHÔNG đưa vào bản mới - bạn vẫn còn trong dự án cũ.


--------------------------------------------------------------------------
9. LỖI LOGIC / BẢO MẬT ĐÃ SỬA
--------------------------------------------------------------------------
  BẢO MẬT
   [x] Mật khẩu ứng dụng Gmail bị ghi thẳng trong 2 file code -> chuyển sang cấu hình.
   [x] delete_customer.php chỉ kiểm tra "đã đăng nhập", KHÔNG kiểm tra admin ->
       bất kỳ khách nào cũng xoá được tài khoản người khác (qua đường dẫn GET).
       Nay mọi thao tác ghi đều là POST + CSRF + require_admin().
   [x] Thêm CSRF token cho mọi form; các thao tác đổi dữ liệu không còn dùng GET.
   [x] Vai trò đọc mới từ DB mỗi request (trước: lưu trong session, đổi quyền
       không có hiệu lực cho tới khi đăng xuất).
   [x] Token đặt lại mật khẩu chỉ lưu dạng băm SHA-256, dùng 1 lần, hết hạn 1 giờ,
       phản hồi không tiết lộ email có tồn tại hay không.
   [x] Giới hạn đăng nhập sai (5 lần / 5 phút), session_regenerate_id khi đăng nhập.
   [x] Chống XSS (escape mọi dữ liệu xuất ra, làm sạch HTML bài viết sản phẩm),
       chống open-redirect, chống path-traversal khi xoá ảnh, kiểm tra loại file
       thật (finfo) khi tải ảnh, chặn thực thi PHP trong uploads/.
   [x] Không tự xoá / hạ quyền chính mình, luôn còn ít nhất 1 admin.
  LOGIC NGHIỆP VỤ
   [x] Giá & tồn kho được tính lại phía server khi đặt hàng, khoá dòng (FOR UPDATE)
       trong transaction -> không bán vượt tồn kho khi nhiều người mua cùng lúc.
   [x] Giỏ hàng bỏ qua phiên bản (màu/dung lượng) nên sai giá -> nay lưu & tính giá
       theo từng phiên bản; đơn hàng lưu phiên bản đã chọn.
   [x] Đơn chuyển khoản trước đây lưu RỖNG tên/email/SĐT/địa chỉ -> nay tạo đơn
       đầy đủ thông tin; 7 đơn cũ bị lỗi này đã được điền lại từ tài khoản.
   [x] Admin huỷ đơn / duyệt trả hàng không hoàn kho -> nay hoàn kho đúng 1 lần.
   [x] Đổi trạng thái đơn tuỳ ý (nhảy cóc) -> nay theo luồng hợp lệ:
       Chờ -> Xác nhận -> Đang giao -> Đã giao (huỷ được trước khi giao).
   [x] "Mua ngay" từng làm giỏ hàng thường bị ghi đè/lẫn -> tách riêng.
   [x] Xoá sản phẩm đã có đơn hàng bị lỗi khoá ngoại -> nay xoá được, lịch sử đơn
       vẫn giữ nhờ lưu sẵn tên/ảnh/giá.
   [x] Lọc RAM "8GB" khớp nhầm bộ nhớ "128GB" -> dùng so khớp chính xác.
   [x] Danh sách ID danh mục phụ kiện [5,6,7,8] viết cứng ở nhiều trang -> nay là
       cột danh_muc.loai.
   [x] Đếm ngược Flash Sale là giả (luôn "còn 2 ngày") -> nay đếm thật đến hết ngày.
   [x] Hạng thành viên chỉ để "cho đẹp" -> nay có ưu đãi thật và tự nâng hạng.
   [x] Điểm trung bình/số đánh giá lưu lệch so với bảng đánh giá -> tính lại.
   [x] $_SESSION['user_name'] / ['user_email'] được dùng nhưng chưa bao giờ được gán.
  DỮ LIỆU MẪU ĐÃ LÀM SẠCH
   - Tên danh mục thiếu dấu ("Sac du phong", "Op lung", "Cap sac", "Sam sung").
   - Tên sản phẩm sai: "Sam sung s23" -> "Samsung Galaxy S23", "Vivo x200 pro"...
   - Sản phẩm #7 là dữ liệu thử ("Test") -> đổi thành "Tai nghe Apple AirPods 2".
   - Bài viết rỗng lưu bằng chuỗi "0" -> NULL.


--------------------------------------------------------------------------
10. VIỆC BẠN CẦN LÀM NGAY
--------------------------------------------------------------------------
  1) THU HỒI mật khẩu ứng dụng Gmail cũ trong dự án gốc (jqnk xgeu dqoo bwya).
     Nó đã nằm trong mã nguồn (và có thể đã lên GitHub) nên coi như đã lộ.
     Vào https://myaccount.google.com/apppasswords -> xoá, rồi tạo mật khẩu mới
     (chỉ đặt trong config/config.local.php).
  2) Đổi mật khẩu tài khoản admin@techphone.vn.
  3) Cập nhật số hotline, địa chỉ, email, thông tin ngân hàng trong config.
  4) Thay ảnh QR assets/img/machuyenkhoan.jpg bằng QR của bạn.
  5) Nếu đưa lên GitHub: kiểm tra file config/config.local.php KHÔNG bị commit.


--------------------------------------------------------------------------
11. XỬ LÝ SỰ CỐ
--------------------------------------------------------------------------
  - "Không kết nối được cơ sở dữ liệu": bật MySQL trong XAMPP, kiểm tra đã import
    database/techphone.sql chưa, kiểm tra user/mật khẩu trong config.local.php.
  - Trang trắng / lỗi 500: mở storage/logs/php-error.log để xem lỗi chi tiết.
  - Ảnh/CSS không hiện: kiểm tra thư mục đặt trong htdocs đúng tên và truy cập
    qua http://localhost/... (không mở file trực tiếp bằng đường dẫn ổ đĩa).
  - Tải ảnh sản phẩm lỗi: tăng upload_max_filesize và post_max_size trong php.ini
    (ví dụ 20M) rồi restart Apache.
  - Không nhận được email: kiểm tra 'enabled' => true, dùng "Mật khẩu ứng dụng"
    (không phải mật khẩu Gmail), xem storage/logs/php-error.log.
  - Muốn nạp lại dữ liệu mẫu từ đầu: import lại database/techphone.sql
    (file tự DROP và tạo lại các bảng - sẽ MẤT dữ liệu hiện có).


--------------------------------------------------------------------------
12. TRIỂN KHAI THẬT & HƯỚNG PHÁT TRIỂN
--------------------------------------------------------------------------
  Khi đưa lên hosting:
   - config.local.php:  'app' => ['env' => 'production', 'debug' => false]
   - Dùng HTTPS; tạo user MySQL riêng (không dùng root).
   - Đặt thư mục gốc web (document root) trỏ vào thư mục dự án; các thư mục
     app/, config/, database/, storage/, views/ đã có .htaccess chặn truy cập.
  Có thể làm tiếp:
   - Cổng thanh toán thật (VNPay/MoMo) + tự đối soát chuyển khoản.
   - Phí vận chuyển theo khu vực, mã giảm giá (coupon).
   - Tồn kho theo từng phiên bản (hiện tính theo sản phẩm).
   - Đánh giá chỉ cho người đã mua; ảnh trong đánh giá.
   - Thông báo email khi đơn đổi trạng thái; xuất báo cáo Excel.
   - Viết test tự động (PHPUnit) cho app/models.
