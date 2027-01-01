<?php
// Included at the top of every page: starts the session, connects to MySQL,
// and holds the small functions that all pages share.
session_start();
date_default_timezone_set('Asia/Dhaka');                     // Bangladesh time in PHP
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // errors throw exceptions

try {
    $conn = mysqli_connect('localhost', 'root', '', 'masjidly');   // XAMPP defaults
} catch (mysqli_sql_exception $ex) {
    die('Cannot connect to MySQL. Is it started in the XAMPP Control Panel, and is database.sql imported?');
}
mysqli_set_charset($conn, 'utf8mb4');
mysqli_query($conn, "SET time_zone = '+06:00'");             // Bangladesh time in MySQL

// An admin can change someone's role while they are logged in, so read it again on every page.
if (isset($_SESSION['user_id'])) {
    $_SESSION['role'] = run_one("SELECT role FROM users WHERE user_id = ?", [$_SESSION['user_id']])['role'] ?? 'member';
}

// ---------- Database ----------

// Run one SQL query. Each ? in the SQL is filled with the next value from $values.
// Example: run("SELECT * FROM funds WHERE fund_id = ?", [3]);
// It is the same prepare + bind + execute that login.php does step by step.
function run($sql, $values = []) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($values) {
        $types = str_repeat('s', count($values));            // send every value as text; MySQL converts it
        mysqli_stmt_bind_param($stmt, $types, ...$values);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);                    // the rows, when it was a SELECT
}

// Same as run(), but gives back only the first row (or null when nothing was found).
function run_one($sql, $values = []) {
    return mysqli_fetch_assoc(run($sql, $values));
}

// ---------- Printing ----------

// Safely print text coming from the database or a form.
function e($text) {
    return htmlspecialchars($text ?? '');
}

// 12500 -> Tk 12,500.00
function money($amount) {
    return 'Tk ' . number_format((float) $amount, 2);
}

// quran_class -> Quran class
function label($word) {
    return ucfirst(str_replace('_', ' ', $word ?? ''));
}

// ---------- Moving between pages ----------

// Go to another page. The message is shown once at the top of that page (see header.php).
function go($page, $message = '', $kind = 'success') {
    if ($message !== '') {
        $_SESSION['message'] = $message;
        $_SESSION['kind']    = $kind;                        // 'success' (green) or 'error' (red)
    }
    header('Location: ' . $page);
    exit;
}

// Put at the top of pages that need any logged-in user.
function login_only() {
    if (!isset($_SESSION['user_id'])) {
        go('/masjidly/login.php', 'Please log in first.', 'error');
    }
}

// Put at the top of every page in admin/: sends everyone else to the login page.
function admin_only() {
    if (($_SESSION['role'] ?? '') !== 'admin') {
        go('/masjidly/login.php', 'Only admins can open that page.', 'error');
    }
}
