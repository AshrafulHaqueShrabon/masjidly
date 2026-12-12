<?php
// includes/db.php - one database connection shared by every page.

// Make mysqli throw an exception when a query fails, so errors are never silent.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Connection settings. These are XAMPP's defaults: user root, no password, port 3306.
// If MySQL on your laptop uses another port (Part 2), change DB_PORT on your laptop only.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'masjidly';
const DB_PORT = 3306;

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+06:00'");   // Bangladesh time, the same as PHP (init.php)

// Run any SQL that has ? placeholders.
// $types has one letter per value: i = integer, d = decimal, s = string.
// Dates and times are sent as strings ('2026-11-04', '13:15').
function db_run(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// SELECT many rows -> array of rows (each row is an associative array).
function db_all(string $sql, string $types = '', array $params = []): array
{
    return db_run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// SELECT one row -> the row, or null when nothing matched.
function db_one(string $sql, string $types = '', array $params = []): ?array
{
    return db_run($sql, $types, $params)->get_result()->fetch_assoc() ?: null;
}
