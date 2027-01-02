<?php
// connection and common functions
session_start();
date_default_timezone_set('Asia/Dhaka');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // show db errors

try {
    $conn = mysqli_connect('localhost', 'root', '', 'masjidly');
} catch (mysqli_sql_exception $ex) {
    die('Cannot connect to MySQL. Is it started in the XAMPP Control Panel, and is database.sql imported?');
}
mysqli_set_charset($conn, 'utf8mb4');
mysqli_query($conn, "SET time_zone = '+06:00'");

// get the latest role
if (isset($_SESSION['user_id'])) {
    $_SESSION['role'] = run_one("SELECT role FROM users WHERE user_id = ?", [$_SESSION['user_id']])['role'] ?? 'member';
}

// run a query, ? = values
function run($sql, $values = []) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($values) {
        $types = str_repeat('s', count($values));
        mysqli_stmt_bind_param($stmt, $types, ...$values);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// only the first row
function run_one($sql, $values = []) {
    return mysqli_fetch_assoc(run($sql, $values));
}

// safe output
function e($text) {
    return htmlspecialchars($text ?? '');
}

// money format
function money($amount) {
    return 'Tk ' . number_format((float) $amount, 2);
}

// quran_class -> Quran class
function label($word) {
    return ucfirst(str_replace('_', ' ', $word ?? ''));
}

// redirect with a message
function go($page, $message = '', $kind = 'success') {
    if ($message !== '') {
        $_SESSION['message'] = $message;
        $_SESSION['kind']    = $kind;
    }
    header('Location: ' . $page);
    exit;
}

// login needed
function login_only() {
    if (!isset($_SESSION['user_id'])) {
        go('/masjidly/login.php', 'Please log in first.', 'error');
    }
}

// admin only
function admin_only() {
    if (($_SESSION['role'] ?? '') !== 'admin') {
        go('/masjidly/login.php', 'Only admins can open that page.', 'error');
    }
}
