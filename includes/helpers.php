<?php
// includes/helpers.php - small functions used on every page.

// Escape text before printing it into HTML. Use it for EVERY value from the database.
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// 125000 -> "Tk 125,000.00"
function money($amount): string
{
    return 'Tk ' . number_format((float) $amount, 2);
}

// Send the browser to another page and stop this one.
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Save a one-time message to show on the next page.
// $type is 'success', 'error', 'info' or 'warning' (the colours are in style.css).
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Print the saved message once, then forget it.
function show_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="flash ' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
}

// Is $text a real date written as YYYY-MM-DD? (2026-02-30 is not.)
function is_date(string $text): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $text);
    return $d !== false && $d->format('Y-m-d') === $text;
}

// Is $text a month written as YYYY-MM, as <input type="month"> sends it?
function is_month(string $text): bool
{
    return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $text);
}

// "2026-11-04" -> "4 Nov 2026" (an empty string for NULL)
function nice_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '';
}

// The words people see for the values stored in ENUM columns.
function label(string $value): string
{
    $words = [
        'cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank transfer',
        'regular' => 'Regular', 'jumuah_collection' => "Jumu'ah collection",
        'iftar_sponsorship' => 'Iftar sponsorship',
        'imam' => 'Imam', 'muazzin' => 'Muazzin', 'khadem' => 'Khadem', 'other' => 'Other',
        'fajr' => 'Fajr', 'dhuhr' => 'Dhuhr', 'asr' => 'Asr', 'maghrib' => 'Maghrib',
        'isha' => 'Isha', 'jumuah' => "Jumu'ah",
        'taleem' => 'Taleem', 'waz' => 'Waz', 'quran_class' => 'Quran class',
        'meeting' => 'Meeting', 'notice' => 'Notice',
    ];
    return $words[$value] ?? ucfirst($value);
}

// "MSJ-000102" from a donation_id (the same format the SQL builds with LPAD)
function receipt_no(int $donation_id): string
{
    return 'MSJ-' . str_pad((string) $donation_id, 6, '0', STR_PAD_LEFT);
}
