<?php
/** Kết nối MySQL (mysqli) + các hàm truy vấn dùng prepared statement. */
declare(strict_types=1);

function db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) return $conn;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $c = cfg('db');
    try {
        $conn = new mysqli($c['host'], $c['user'], $c['pass'], $c['name'], (int) $c['port']);
        $conn->set_charset('utf8mb4');
    } catch (mysqli_sql_exception $ex) {
        error_log('DB connect: ' . $ex->getMessage());
        http_response_code(500);
        $detail = cfg('app.debug') ? $ex->getMessage() : '';
        exit('<!doctype html><meta charset="utf-8"><title>Lỗi CSDL</title>'
            . '<body style="font-family:system-ui;max-width:560px;margin:15vh auto;padding:0 1rem">'
            . '<h2>Không kết nối được cơ sở dữ liệu</h2>'
            . '<p>Hãy bật MySQL trong XAMPP, import <code>database/techphone.sql</code> và kiểm tra <code>config/config.local.php</code>.</p>'
            . ($detail ? '<pre style="background:#f4f4f4;padding:.75rem;border-radius:.5rem">' . e($detail) . '</pre>' : '')
            . '</body>');
    }
    return $conn;
}

/** Chuẩn bị + thực thi câu lệnh; kiểu tham số tự suy ra từ giá trị PHP. */
function db_run(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) || is_bool($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $params = array_map(fn($p) => is_bool($p) ? (int) $p : $p, array_values($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, array $params = []): array
{
    $stmt = db_run($sql, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_one(string $sql, array $params = []): ?array
{
    $rows = db_all($sql, $params);
    return $rows[0] ?? null;
}

function db_val(string $sql, array $params = [])
{
    $row = db_one($sql, $params);
    return $row ? reset($row) : null;
}

/** INSERT/UPDATE/DELETE => số dòng bị ảnh hưởng. */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db_run($sql, $params);
    $n = $stmt->affected_rows;
    $stmt->close();
    return $n;
}

function db_insert(string $sql, array $params = []): int
{
    $stmt = db_run($sql, $params);
    $id = (int) $stmt->insert_id;
    $stmt->close();
    return $id;
}

/** Tạo chuỗi "?,?,?" cho mệnh đề IN. */
function db_in(array $values): string
{
    return implode(',', array_fill(0, count($values), '?'));
}

/** Chạy $fn trong transaction; lỗi => rollback và ném lại exception. */
function db_transaction(callable $fn)
{
    $conn = db();
    $conn->begin_transaction();
    try {
        $result = $fn();
        $conn->commit();
        return $result;
    } catch (Throwable $ex) {
        $conn->rollback();
        throw $ex;
    }
}
