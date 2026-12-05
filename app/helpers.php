<?php
/** Hàm tiện ích dùng chung toàn site. */
declare(strict_types=1);

// ---------- Cấu hình ----------
function cfg(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

// ---------- Escape / định dạng ----------
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($amount): string
{
    return number_format((float) $amount, 0, ',', '.') . '₫';
}

function fmt_date($ts, string $format = 'd/m/Y H:i'): string
{
    if (!$ts) return '—';
    return date($format, is_numeric($ts) ? (int) $ts : strtotime((string) $ts));
}

function str_limit(string $text, int $length = 100): string
{
    $text = trim(strip_tags($text));
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length - 1) . '…' : $text;
}

function json_list($json): array
{
    $data = json_decode((string) $json, true);
    return is_array($data) ? $data : [];
}

// ---------- URL ----------
function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    $configured = cfg('app.base_url');
    if ($configured !== null) {
        return $base = rtrim((string) $configured, '/');
    }
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root    = realpath(ROOT_PATH);
    if ($docRoot && $root) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $root    = str_replace('\\', '/', $root);
        if (strpos($root, $docRoot) === 0) {
            return $base = rtrim(substr($root, strlen($docRoot)), '/');
        }
    }
    return $base = '';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $v;
}

/** Trả về URL ảnh sản phẩm; nếu file không tồn tại thì dùng ảnh placeholder. */
function img(?string $path): string
{
    if ($path && preg_match('#^https?://#i', $path)) return $path;
    if ($path && is_file(ROOT_PATH . '/' . ltrim($path, '/'))) return url($path);
    return url('assets/img/placeholder.svg');
}

function redirect(string $path = '', int $status = 302): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

/** Chỉ cho phép chuyển hướng nội bộ (chống open-redirect). */
function safe_return_url(?string $target, string $fallback = ''): string
{
    if (!$target) return $fallback;
    $parts = parse_url($target);
    if ($parts === false) return $fallback;
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (isset($parts['host']) && strcasecmp($parts['host'], $host) !== 0) return $fallback;
    $path  = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    $base  = base_url();
    if ($base !== '' && strpos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    return ltrim($path, '/') ?: $fallback;
}

function redirect_back(string $fallback = ''): void
{
    redirect(safe_return_url($_SERVER['HTTP_REFERER'] ?? null, $fallback));
}

/** Giữ nguyên query string hiện tại, thay/xoá một vài tham số. */
function query_with(array $changes = []): string
{
    $params = array_merge($_GET, $changes);
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') unset($params[$k]);
    }
    return $params ? '?' . http_build_query($params) : '';
}

// ---------- Request ----------
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $titles = [403 => 'Không có quyền truy cập', 404 => 'Không tìm thấy trang', 419 => 'Phiên làm việc đã hết hạn', 500 => 'Lỗi hệ thống'];
    $page_title = $titles[$code] ?? 'Lỗi';
    $error_code = $code;
    $error_message = $message ?: $page_title;
    require ROOT_PATH . '/views/error.php';
    exit;
}

// ---------- Flash message & old input ----------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function remember_input(array $data, array $except = ['password', 'confirm_password', 'current_password', 'new_password', 'csrf_token']): void
{
    $_SESSION['old'] = array_diff_key($data, array_flip($except));
}

function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        if (is_ajax()) json_response(['ok' => false, 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 419);
        abort(419, 'Phiên làm việc đã hết hạn. Vui lòng quay lại và thử lại.');
    }
}

/** Mọi action thay đổi dữ liệu phải gọi hàm này: chỉ nhận POST + kiểm tra CSRF. */
function require_post(): void
{
    if (!is_post()) abort(404);
    csrf_check();
}

// ---------- Phân trang ----------
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page  = min(max(1, $page), $pages);
    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $page,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
    ];
}

// ---------- Nhãn trạng thái ----------
function order_status_meta(string $status): array
{
    static $map = [
        'dang_cho'      => ['Chờ xác nhận', 'warning',   'fa-clock'],
        'dang_xac_nhan' => ['Đã xác nhận',  'info',      'fa-clipboard-check'],
        'dang_giao'     => ['Đang giao',    'primary',   'fa-truck-fast'],
        'da_giao'       => ['Đã giao',      'success',   'fa-circle-check'],
        'da_huy'        => ['Đã huỷ',       'danger',    'fa-ban'],
        'da_tra_hang'   => ['Đã trả hàng',  'secondary', 'fa-rotate-left'],
    ];
    return $map[$status] ?? [$status, 'secondary', 'fa-circle'];
}

function order_status_badge(string $status): string
{
    [$label, $color, $icon] = order_status_meta($status);
    return '<span class="badge badge-soft bg-' . $color . '"><i class="fa-solid ' . $icon . ' me-1"></i>' . e($label) . '</span>';
}

function request_status_label(string $status): ?string
{
    static $map = [
        'cho_huy'          => 'Chờ duyệt huỷ đơn',
        'cho_tra_hang'     => 'Chờ duyệt trả hàng',
        'tu_choi_huy'      => 'Yêu cầu huỷ bị từ chối',
        'tu_choi_tra_hang' => 'Yêu cầu trả hàng bị từ chối',
    ];
    return $map[$status] ?? null;
}

function payment_label(string $method): string
{
    return $method === 'bank_transfer' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)';
}

function rank_badge(?string $rank): string
{
    $ranks = cfg('ranks');
    if (!$rank || !isset($ranks[$rank])) {
        return '<span class="badge badge-soft bg-secondary">Chưa có hạng</span>';
    }
    return '<span class="badge rank-badge rank-' . e($rank) . '"><i class="fa-solid fa-medal me-1"></i>' . e($ranks[$rank]['label']) . '</span>';
}

function stars(float $rating, bool $withEmpty = true): string
{
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i)            $html .= '<i class="fa-solid fa-star"></i>';
        elseif ($rating >= $i - 0.5)  $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        elseif ($withEmpty)           $html .= '<i class="fa-regular fa-star"></i>';
    }
    return '<span class="stars">' . $html . '</span>';
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^(0|\+84)[0-9]{9,10}$/', preg_replace('/[\s.\-]/', '', $phone));
}

/** Làm sạch HTML do admin nhập (bài viết sản phẩm): chỉ giữ thẻ/thuộc tính an toàn. */
function sanitize_html(?string $html): string
{
    $html = trim((string) $html);
    if ($html === '') return '';
    $allowed = ['p','br','b','strong','i','em','u','ul','ol','li','h2','h3','h4','h5','a','img','blockquote','table','thead','tbody','tr','th','td','span','div','figure','figcaption','hr'];
    $keepAttrs = ['href', 'src', 'alt', 'title', 'colspan', 'rowspan'];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $clean = function (DOMNode $node) use (&$clean, $allowed, $keepAttrs) {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowed, true)) {
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta'], true)) {
                        $node->removeChild($child);
                    } else {                      // bỏ thẻ nhưng giữ nội dung
                        $clean($child);
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                    }
                    continue;
                }
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->name);
                    $val = strtolower(trim($attr->value));
                    if (!in_array($name, $keepAttrs, true) || preg_match('/^\s*(javascript|data|vbscript):/i', $val)) {
                        $child->removeAttribute($attr->name);
                    }
                }
                if ($tag === 'a') { $child->setAttribute('rel', 'noopener noreferrer'); }
                $clean($child);
            }
        }
    };
    $root = $doc->getElementById('root');
    if (!$root) return e($html);
    $clean($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return $out;
}
