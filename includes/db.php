<?php
// Koneksi MySQLi + helper prepared statement. Semua query WAJIB lewat helper ini.
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // error menjadi exception
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.');
}

/** Menjalankan prepared statement; $types contoh "is", $params array nilai. */
function db_run(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $st = $conn->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}

/** Semua baris hasil SELECT. */
function db_all(string $sql, string $types = '', array $params = []): array
{
    return db_run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Satu baris hasil SELECT (atau null). */
function db_one(string $sql, string $types = '', array $params = []): ?array
{
    return db_all($sql, $types, $params)[0] ?? null;
}

/** INSERT/UPDATE/DELETE; mengembalikan insert_id bila ada, jika tidak jumlah baris terpengaruh. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    global $conn;
    $st = db_run($sql, $types, $params);
    return $conn->insert_id ?: $st->affected_rows;
}
