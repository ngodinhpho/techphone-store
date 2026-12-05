<?php
/** Truy vấn danh mục & sản phẩm. */
declare(strict_types=1);

const PRICE_RANGES = [
    '0-5000000'         => 'Dưới 5 triệu',
    '5000000-10000000'  => '5 – 10 triệu',
    '10000000-20000000' => '10 – 20 triệu',
    '20000000-30000000' => '20 – 30 triệu',
    '30000000-'         => 'Trên 30 triệu',
];
const FILTER_RAM        = ['6', '8', '12', '16'];
const FILTER_STORAGE    = ['128', '256', '512', '1TB'];
const FILTER_RESOLUTION = ['FHD+' => 'FHD+', '1.5K' => '1.5K', '2K' => '2K / QHD+'];
const SORT_OPTIONS = [
    'newest'     => 'Mới nhất',
    'popular'    => 'Bán chạy',
    'price_asc'  => 'Giá tăng dần',
    'price_desc' => 'Giá giảm dần',
    'discount'   => 'Giảm giá nhiều',
    'rating'     => 'Đánh giá cao',
];

// ---------------- Danh mục ----------------
function categories_all(?string $type = null): array
{
    static $all = null;
    $all ??= db_all('SELECT ma_dm, ten, loai, mo_ta, ngay_tao FROM danh_muc ORDER BY ten');
    if ($type === null) return $all;
    return array_values(array_filter($all, fn($c) => $c['loai'] === $type));
}

function category_find(int $id): ?array
{
    foreach (categories_all() as $c) if ((int) $c['ma_dm'] === $id) return $c;
    return null;
}

// ---------------- Sản phẩm ----------------
/** Giải mã các cột JSON và tính các trường phụ. */
function product_hydrate(array $p): array
{
    $p['images']   = array_values(array_unique(array_filter(array_merge([$p['anh_dai_dien']], json_list($p['danh_sach_anh'] ?? '[]')))));
    $p['specs']    = json_list($p['chi_tiet_ky_thuat'] ?? '{}');
    $p['variants'] = product_variants($p);
    $p['discount'] = product_discount_percent($p);
    return $p;
}

function product_variants(array $p): array
{
    $out = [];
    foreach (json_list($p['bien_the'] ?? '[]') as $v) {
        if (!is_array($v)) continue;
        $color = trim((string) ($v['color'] ?? ''));
        $storage = trim((string) ($v['storage'] ?? ''));
        if ($color === '' && $storage === '') continue;
        $out[] = ['color' => $color, 'storage' => $storage, 'price' => (float) ($v['price'] ?? 0)];
    }
    return $out;
}

function product_find(int $id): ?array
{
    $p = db_one('SELECT sp.*, dm.ten AS ten_dm, dm.loai FROM san_pham sp LEFT JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm WHERE sp.ma_sp = ?', [$id]);
    return $p ? product_hydrate($p) : null;
}

function product_discount_percent(array $p): int
{
    $orig = (float) ($p['gia_goc'] ?? 0);
    $sale = (float) $p['gia_ban'];
    return ($orig > 0 && $sale < $orig) ? (int) round((1 - $sale / $orig) * 100) : 0;
}

/** Tìm biến thể khớp màu/dung lượng (null nếu sản phẩm không có biến thể). */
function product_variant_match(array $p, string $color, string $storage): ?array
{
    foreach ($p['variants'] as $v) {
        if ($v['color'] === $color && $v['storage'] === $storage) return $v;
    }
    return null;
}

function product_recalc_rating(int $id): void
{
    db_exec('UPDATE san_pham s SET
                s.so_danh_gia = (SELECT COUNT(*) FROM danh_gia d WHERE d.ma_sp = s.ma_sp),
                s.xep_hang    = COALESCE((SELECT ROUND(AVG(d.diem_xep_hang), 1) FROM danh_gia d WHERE d.ma_sp = s.ma_sp), 0)
             WHERE s.ma_sp = ?', [$id]);
}

/**
 * Tìm kiếm + lọc + sắp xếp + phân trang.
 * $f: q, category(int|int[]), type(phone|accessory), condition(new|old), price_min, price_max,
 *     price_range[], rating, ram[], storage[], resolution[], flash(bool), in_stock(bool), sort
 */
function products_query(array $f, int $page, int $perPage): array
{
    $where = ['1=1'];
    $params = [];

    if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $where[] = '(sp.ten LIKE ? OR dm.ten LIKE ?)';
        array_push($params, $like, $like);
    }
    $cats = array_values(array_filter(array_map('intval', (array) ($f['category'] ?? []))));
    if ($cats) {
        $where[] = 'sp.ma_dm IN (' . db_in($cats) . ')';
        array_push($params, ...$cats);
    }
    if (($f['type'] ?? '') === 'phone')     $where[] = "dm.loai = 'dien_thoai'";
    if (($f['type'] ?? '') === 'accessory') $where[] = "dm.loai = 'phu_kien'";
    if (($f['condition'] ?? '') === 'new')  $where[] = 'sp.la_hang_moi = 1';
    if (($f['condition'] ?? '') === 'old')  $where[] = 'sp.la_hang_moi = 0';
    if (!empty($f['flash']))                $where[] = 'sp.la_flash_sale = 1';
    if (!empty($f['in_stock']))             $where[] = 'sp.ton_kho > 0';

    if (is_numeric($f['price_min'] ?? null)) { $where[] = 'sp.gia_ban >= ?'; $params[] = (int) $f['price_min']; }
    if (is_numeric($f['price_max'] ?? null)) { $where[] = 'sp.gia_ban <= ?'; $params[] = (int) $f['price_max']; }
    if ((int) ($f['rating'] ?? 0) > 0)       { $where[] = 'sp.xep_hang >= ?'; $params[] = (int) $f['rating']; }

    // Khoảng giá nhanh (OR giữa các khoảng đã chọn)
    $ranges = [];
    foreach ((array) ($f['price_range'] ?? []) as $r) {
        if (!isset(PRICE_RANGES[$r])) continue;
        [$min, $max] = explode('-', $r);
        $cond = [];
        if ($min !== '') { $cond[] = 'sp.gia_ban >= ?'; $params[] = (int) $min; }
        if ($max !== '') { $cond[] = 'sp.gia_ban < ?';  $params[] = (int) $max; }
        $ranges[] = '(' . implode(' AND ', $cond) . ')';
    }
    if ($ranges) $where[] = '(' . implode(' OR ', $ranges) . ')';

    // Thông số kỹ thuật: dùng JSON_EXTRACT + REGEXP để "8GB" không khớp nhầm "128GB"
    $spec = function (array $values, string $path, callable $toPattern) use (&$where, &$params, $f) {
        $conds = [];
        foreach ($values as $v) {
            $pattern = $toPattern((string) $v);
            if ($pattern === null) continue;
            $conds[] = "COALESCE(JSON_UNQUOTE(JSON_EXTRACT(sp.chi_tiet_ky_thuat, '$path')), '') REGEXP ?";
            $params[] = $pattern;
        }
        if ($conds) $where[] = '(' . implode(' OR ', $conds) . ')';
    };
    $spec((array) ($f['ram'] ?? []), '$."Bộ nhớ & Lưu trữ"."RAM"',
        fn($v) => in_array($v, FILTER_RAM, true) ? '(^|[^0-9.])' . $v . '([^0-9]|$)' : null);
    $spec((array) ($f['storage'] ?? []), '$."Bộ nhớ & Lưu trữ"."Dung lượng lưu trữ"',
        fn($v) => !in_array($v, FILTER_STORAGE, true) ? null
            : ($v === '1TB' ? '(^|[^0-9])1 ?TB' : '(^|[^0-9.])' . $v . '([^0-9]|$)'));
    $resolutionMap = ['FHD+' => 'FHD\\+|1080', '1.5K' => '1\\.5K', '2K' => '2K|QHD|1440'];
    $spec((array) ($f['resolution'] ?? []), '$."Màn hình"."Độ phân giải"',
        fn($v) => $resolutionMap[$v] ?? null);

    $join = ' FROM san_pham sp LEFT JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm ';
    $order = 'sp.ngay_tao DESC, sp.ma_sp DESC';
    switch ($f['sort'] ?? 'newest') {
        case 'price_asc':  $order = 'sp.gia_ban ASC'; break;
        case 'price_desc': $order = 'sp.gia_ban DESC'; break;
        case 'rating':     $order = 'sp.xep_hang DESC, sp.so_danh_gia DESC'; break;
        case 'discount':   $order = 'IF(sp.gia_goc > 0, (sp.gia_goc - sp.gia_ban) / sp.gia_goc, 0) DESC'; break;
        case 'popular':
            $join .= " LEFT JOIN (SELECT c.ma_sp, SUM(c.so_luong) AS da_ban
                                    FROM chi_tiet_don_hang c JOIN don_hang d ON d.ma_dh = c.ma_dh
                                   WHERE d.trang_thai NOT IN ('da_huy','da_tra_hang') GROUP BY c.ma_sp) bs ON bs.ma_sp = sp.ma_sp ";
            $order = 'COALESCE(bs.da_ban, 0) DESC, sp.ma_sp DESC';
            break;
    }

    $whereSql = ' WHERE ' . implode(' AND ', $where);
    $total = (int) db_val('SELECT COUNT(*)' . $join . $whereSql, $params);
    $pager = paginate($total, $perPage, $page);

    $rows = db_all(
        'SELECT sp.ma_sp, sp.ten, sp.ma_dm, sp.gia_ban, sp.gia_goc, sp.ton_kho, sp.xep_hang, sp.so_danh_gia,
                sp.anh_dai_dien, sp.la_hang_moi, sp.la_flash_sale, sp.giam_gia_flash_sale, sp.ngay_tao, dm.ten AS ten_dm, dm.loai'
        . $join . $whereSql . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?',
        array_merge($params, [$perPage, $pager['offset']])
    );
    foreach ($rows as &$r) $r['discount'] = product_discount_percent($r);
    return ['rows' => $rows, 'pager' => $pager];
}

function products_simple(string $where, array $params, string $order, int $limit): array
{
    $rows = db_all(
        "SELECT sp.ma_sp, sp.ten, sp.ma_dm, sp.gia_ban, sp.gia_goc, sp.ton_kho, sp.xep_hang, sp.so_danh_gia,
                sp.anh_dai_dien, sp.la_hang_moi, sp.la_flash_sale, dm.ten AS ten_dm, dm.loai
           FROM san_pham sp LEFT JOIN danh_muc dm ON dm.ma_dm = sp.ma_dm
          WHERE $where ORDER BY $order LIMIT $limit", $params);
    foreach ($rows as &$r) $r['discount'] = product_discount_percent($r);
    return $rows;
}

function products_related(array $p, int $limit = 4): array
{
    return products_simple('sp.ma_dm <=> ? AND sp.ma_sp <> ?', [$p['ma_dm'], $p['ma_sp']], 'RAND()', $limit);
}
