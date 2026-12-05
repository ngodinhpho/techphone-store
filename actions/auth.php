<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/_respond.php';
require_post();

$action = input('action');

switch ($action) {
    case 'login': {
        $email = mb_strtolower((string) input('email'));
        $wait = login_throttled();
        if ($wait > 0) {
            flash('danger', 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . ceil($wait / 60) . ' phút.');
            redirect('login.php');
        }
        $user = db_one('SELECT * FROM nguoi_dung WHERE email = ?', [$email]);
        if (!$user || !password_verify((string) ($_POST['password'] ?? ''), $user['mat_khau'])) {
            login_register_failure();
            remember_input(['email' => $email]);
            flash('danger', 'Email hoặc mật khẩu không chính xác.');
            redirect('login.php');
        }
        if (password_needs_rehash($user['mat_khau'], PASSWORD_DEFAULT)) {
            db_exec('UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nd = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $user['ma_nd']]);
        }
        login_user($user);
        clear_old();
        $return = $_SESSION['return_to'] ?? '';
        unset($_SESSION['return_to']);
        flash('success', 'Chào mừng ' . $user['ten'] . ' quay trở lại!');
        redirect($return ?: ($user['vai_tro'] === 'admin' ? 'admin/' : 'index.php'));
    }

    case 'register': {
        $name  = (string) input('name');
        $email = mb_strtolower((string) input('email'));
        $pass  = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        remember_input(['name' => $name, 'email' => $email]);

        $error = null;
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $error = 'Họ tên phải từ 2 đến 100 ký tự.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Email không hợp lệ.';
        elseif ($e = password_error($pass)) $error = $e;
        elseif ($pass !== $confirm) $error = 'Mật khẩu xác nhận không khớp.';
        elseif (db_val('SELECT COUNT(*) FROM nguoi_dung WHERE email = ?', [$email]) > 0) $error = 'Email này đã được đăng ký.';
        if ($error) { flash('danger', $error); redirect('register.php'); }

        $id = db_insert('INSERT INTO nguoi_dung (ten, email, mat_khau) VALUES (?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        clear_old();
        login_user(['ma_nd' => $id]);
        flash('success', 'Đăng ký thành công! Chào mừng bạn đến với ' . cfg('app.name') . '.');
        redirect('index.php');
    }

    case 'logout':
        logout_user();
        session_start();
        flash('success', 'Bạn đã đăng xuất.');
        redirect('index.php');

    case 'forgot': {
        $email = mb_strtolower((string) input('email'));
        $generic = 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('danger', 'Email không hợp lệ.'); redirect('forgot-password.php'); }

        $user = db_one('SELECT ma_nd, ten FROM nguoi_dung WHERE email = ?', [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            db_exec('UPDATE nguoi_dung SET token_khoi_phuc = ?, token_het_han = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE ma_nd = ?',
                [hash('sha256', $token), $user['ma_nd']]);
            $scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
            $link = $scheme . '://' . $_SERVER['HTTP_HOST'] . url('reset-password.php?token=' . $token);
            $html = mail_layout('Đặt lại mật khẩu',
                '<p>Xin chào <strong>' . e($user['ten']) . '</strong>,</p>'
                . '<p>Bạn vừa yêu cầu đặt lại mật khẩu. Liên kết có hiệu lực trong <strong>1 giờ</strong>:</p>'
                . '<p style="text-align:center;margin:28px 0"><a href="' . e($link) . '" style="background:#0d6efd;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:bold">Đặt lại mật khẩu</a></p>'
                . '<p style="color:#6b7280;font-size:13px">Nếu không phải bạn yêu cầu, hãy bỏ qua email này.</p>');
            $res = mail_send($email, $user['ten'], 'Đặt lại mật khẩu — ' . cfg('app.name'), $html, "Đặt lại mật khẩu: $link");
            // Chế độ dev (chưa cấu hình SMTP): hiện link để thử nghiệm
            if ($res['logged'] && cfg('app.debug')) {
                flash('warning', 'Chế độ phát triển: chưa cấu hình SMTP nên mail được ghi vào storage/logs/mail.log. Liên kết: ' . $link);
            }
        }
        flash('success', $generic);
        redirect('forgot-password.php');
    }

    case 'reset': {
        $token = (string) input('token');
        $pass = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $user = $token ? db_one('SELECT ma_nd FROM nguoi_dung WHERE token_khoi_phuc = ? AND token_het_han > NOW()', [hash('sha256', $token)]) : null;
        if (!$user) { flash('danger', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.'); redirect('forgot-password.php'); }
        if ($e = password_error($pass)) { flash('danger', $e); redirect('reset-password.php?token=' . urlencode($token)); }
        if ($pass !== $confirm) { flash('danger', 'Mật khẩu xác nhận không khớp.'); redirect('reset-password.php?token=' . urlencode($token)); }
        db_exec('UPDATE nguoi_dung SET mat_khau = ?, token_khoi_phuc = NULL, token_het_han = NULL WHERE ma_nd = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['ma_nd']]);
        flash('success', 'Đặt lại mật khẩu thành công. Hãy đăng nhập bằng mật khẩu mới.');
        redirect('login.php');
    }

    default:
        abort(404);
}
