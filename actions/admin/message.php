<?php
require_once __DIR__ . '/../../app/bootstrap.php';
require_admin();
require_post();

$action = input('action');
$id = (int) input('message_id');
$m = db_one('SELECT * FROM tin_nhan_lien_he WHERE ma_tlh = ?', [$id]);
if (!$m) { flash('danger', 'Không tìm thấy tin nhắn.'); redirect('admin/messages.php'); }

switch ($action) {
    case 'read':
        db_exec("UPDATE tin_nhan_lien_he SET trang_thai = 'da_doc' WHERE ma_tlh = ? AND trang_thai = 'moi'", [$id]);
        redirect_back('admin/messages.php');

    case 'delete':
        db_exec('DELETE FROM tin_nhan_lien_he WHERE ma_tlh = ?', [$id]);
        flash('success', 'Đã xoá tin nhắn.');
        redirect_back('admin/messages.php');

    case 'reply': {
        $text = (string) input('reply');
        if (mb_strlen($text) < 3) { flash('danger', 'Nội dung phản hồi quá ngắn.'); redirect_back('admin/messages.php'); }
        $html = mail_layout('Phản hồi từ ' . cfg('app.name'),
            '<p>Xin chào <strong>' . e($m['ten_nguoi_gui']) . '</strong>,</p><p>' . nl2br(e($text)) . '</p>'
            . '<hr style="border:0;border-top:1px solid #e5e7eb;margin:20px 0"><p style="color:#6b7280;font-size:13px"><em>Tin nhắn của bạn:</em><br>' . nl2br(e($m['noi_dung_tin_nhan'])) . '</p>');
        $res = mail_send($m['email_nguoi_gui'], $m['ten_nguoi_gui'], 'Phản hồi liên hệ — ' . cfg('app.name'), $html, $text);
        if (!$res['ok']) { flash('danger', 'Không gửi được email: ' . $res['error']); redirect_back('admin/messages.php'); }
        db_exec("UPDATE tin_nhan_lien_he SET trang_thai = 'da_tra_loi' WHERE ma_tlh = ?", [$id]);
        flash('success', $res['logged'] ? 'Đã ghi phản hồi vào storage/logs/mail.log (chưa cấu hình SMTP nên chưa gửi email thật).' : 'Đã gửi phản hồi tới ' . $m['email_nguoi_gui'] . '.');
        redirect_back('admin/messages.php');
    }
    default: abort(404);
}
