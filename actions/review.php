<?php
require_once __DIR__ . '/../app/bootstrap.php';
$user = require_login('Vui lòng đăng nhập để đánh giá sản phẩm.');
require_post();

$action = input('action');
$pid = (int) input('product_id');

switch ($action) {
    case 'add': {
        $rating = (int) input('rating');
        $comment = mb_substr((string) input('comment'), 0, 1000);
        if (!product_find($pid)) abort(404);
        if ($rating < 1 || $rating > 5) { flash('danger', 'Vui lòng chọn số sao từ 1 đến 5.'); redirect("product.php?id=$pid#reviews"); }
        if (mb_strlen($comment) < 5) { flash('danger', 'Nhận xét cần có ít nhất 5 ký tự.'); redirect("product.php?id=$pid#reviews"); }
        db_insert('INSERT INTO danh_gia (ma_sp, ma_nd, diem_xep_hang, binh_luan) VALUES (?,?,?,?)', [$pid, $user['ma_nd'], $rating, $comment]);
        product_recalc_rating($pid);
        flash('success', 'Cảm ơn bạn đã đánh giá!');
        redirect("product.php?id=$pid#reviews");
    }

    case 'delete': {   // khách xoá đánh giá của chính mình; admin xoá bất kỳ
        $rid = (int) input('review_id');
        $r = db_one('SELECT ma_sp, ma_nd FROM danh_gia WHERE ma_dg = ?', [$rid]);
        if ($r && ($user['vai_tro'] === 'admin' || (int) $r['ma_nd'] === (int) $user['ma_nd'])) {
            db_exec('DELETE FROM danh_gia WHERE ma_dg = ?', [$rid]);
            product_recalc_rating((int) $r['ma_sp']);
            flash('success', 'Đã xoá đánh giá.');
            redirect('product.php?id=' . $r['ma_sp'] . '#reviews');
        }
        abort(403);
    }

    case 'reply': {    // chỉ admin
        if ($user['vai_tro'] !== 'admin') abort(403);
        $rid = (int) input('review_id');
        $text = mb_substr((string) input('reply'), 0, 1000);
        if ($text === '') { flash('danger', 'Nội dung phản hồi không được trống.'); redirect("product.php?id=$pid#reviews"); }
        db_insert('INSERT INTO phan_hoi_danh_gia (ma_dg, ma_nd, noi_dung_phan_hoi) VALUES (?,?,?)', [$rid, $user['ma_nd'], $text]);
        flash('success', 'Đã gửi phản hồi.');
        redirect("product.php?id=$pid#reviews");
    }

    default:
        abort(404);
}
