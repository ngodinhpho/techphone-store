<?php
/** Xác thực & phân quyền. Session chỉ lưu ma_nd; thông tin/vai trò luôn đọc mới từ DB. */
declare(strict_types=1);

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return $cache = null;
    $user = db_one('SELECT ma_nd, ten, email, so_dien_thoai, vai_tro, hang_thanh_vien FROM nguoi_dung WHERE ma_nd = ?', [(int) $id]);
    if (!$user) {            // tài khoản đã bị xoá
        unset($_SESSION['uid']);
        return $cache = null;
    }
    return $cache = $user;
}

function is_logged_in(): bool { return current_user() !== null; }
function is_admin(): bool     { return (current_user()['vai_tro'] ?? '') === 'admin'; }

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['ma_nd'];
    unset($_SESSION['login_fail']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(?string $message = null): array
{
    $user = current_user();
    if (!$user) {
        if (is_ajax()) json_response(['ok' => false, 'message' => 'Vui lòng đăng nhập.', 'login' => true], 401);
        $_SESSION['return_to'] = $_SERVER['REQUEST_METHOD'] === 'GET'
            ? safe_return_url($_SERVER['REQUEST_URI'] ?? '', '')
            : safe_return_url($_SERVER['HTTP_REFERER'] ?? '', '');
        flash('warning', $message ?: 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        $_SESSION['return_to'] = safe_return_url($_SERVER['REQUEST_URI'] ?? '', 'admin/');
        flash('warning', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
        redirect('login.php');
    }
    if ($user['vai_tro'] !== 'admin') {
        if (is_ajax()) json_response(['ok' => false, 'message' => 'Bạn không có quyền thực hiện.'], 403);
        abort(403, 'Bạn không có quyền truy cập khu vực quản trị.');
    }
    return $user;
}

/** Giới hạn đăng nhập sai: 5 lần / 5 phút (theo session). */
function login_throttled(): int
{
    $f = $_SESSION['login_fail'] ?? ['count' => 0, 'until' => 0];
    return ($f['count'] >= 5 && $f['until'] > time()) ? $f['until'] - time() : 0;
}

function login_register_failure(): void
{
    $f = $_SESSION['login_fail'] ?? ['count' => 0, 'until' => 0];
    if ($f['until'] < time()) $f = ['count' => 0, 'until' => 0];
    $f['count']++;
    $f['until'] = time() + 300;
    $_SESSION['login_fail'] = $f;
}

function password_error(string $password): ?string
{
    if (strlen($password) < 6) return 'Mật khẩu phải có ít nhất 6 ký tự.';
    return null;
}
