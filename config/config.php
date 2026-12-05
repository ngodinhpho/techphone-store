<?php
/**
 * Cấu hình mặc định của ứng dụng.
 * KHÔNG sửa trực tiếp file này khi triển khai: hãy sao chép config.local.example.php
 * thành config.local.php rồi ghi đè các giá trị cần thay (file local không được commit).
 */
return [
    'app' => [
        'name'     => 'Tech Phone',
        'env'      => 'local',          // local | production
        'debug'    => true,             // production => false
        'timezone' => 'Asia/Ho_Chi_Minh',
        'base_url' => null,             // null = tự nhận diện (vd: /techphone)
    ],

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'user' => 'root',
        'pass' => '',
        'name' => 'techphone',
    ],

    // Gửi mail (quên mật khẩu, phản hồi liên hệ). enabled=false => ghi mail vào storage/logs/mail.log
    'mail' => [
        'enabled'    => false,
        'host'       => 'smtp.gmail.com',
        'port'       => 465,
        'secure'     => 'ssl',          // ssl | tls
        'username'   => '',
        'password'   => '',             // Gmail: dùng "Mật khẩu ứng dụng", không dùng mật khẩu đăng nhập
        'from_email' => '',
        'from_name'  => 'Tech Phone',
    ],

    'shop' => [
        'phone'   => '1900 0000',
        'email'   => 'support@techphone.vn',
        'address' => 'Cần Thơ, Việt Nam',
        'per_page'       => 12,
        'admin_per_page' => 15,
    ],

    // Thông tin hiển thị ở trang chuyển khoản
    'bank' => [
        'bank_name'    => 'Ngân hàng (cập nhật trong config.local.php)',
        'account_no'   => '0000000000',
        'account_name' => 'CONG TY TECH PHONE',
        'qr_image'     => 'assets/img/machuyenkhoan.jpg',
    ],

    // Hạng thành viên: ngưỡng tổng chi tiêu (đơn đã giao) & % ưu đãi khi thanh toán
    'ranks' => [
        'bronze'  => ['label' => 'Đồng',       'min_spent' => 5000000,   'discount' => 1],
        'silver'  => ['label' => 'Bạc',        'min_spent' => 20000000,  'discount' => 2],
        'gold'    => ['label' => 'Vàng',       'min_spent' => 50000000,  'discount' => 3],
        'diamond' => ['label' => 'Kim cương',  'min_spent' => 100000000, 'discount' => 5],
    ],
];
