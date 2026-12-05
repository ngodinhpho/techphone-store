<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_post();

$name = (string) input('name');
$email = mb_strtolower((string) input('email'));
$message = (string) input('message');
remember_input(['contact_name' => $name, 'contact_email' => $email, 'contact_message' => $message]);

if (input('website') !== '') redirect('index.php');                 // honeypot: bot điền ô ẩn
if (($_SESSION['last_contact'] ?? 0) > time() - 30) { flash('warning', 'Bạn gửi quá nhanh, vui lòng đợi ít giây.'); redirect('index.php#contact'); }
if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 10) {
    flash('danger', 'Vui lòng nhập họ tên, email hợp lệ và nội dung tối thiểu 10 ký tự.');
    redirect('index.php#contact');
}
db_insert('INSERT INTO tin_nhan_lien_he (ma_nd, ten_nguoi_gui, email_nguoi_gui, noi_dung_tin_nhan) VALUES (?,?,?,?)',
    [current_user()['ma_nd'] ?? null, $name, $email, mb_substr($message, 0, 2000)]);
$_SESSION['last_contact'] = time();
clear_old();
flash('success', 'Cảm ơn bạn! Chúng tôi đã nhận được tin nhắn và sẽ phản hồi qua email.');
redirect('index.php#contact');
