<?php
// Feature 12: download one month's income and spending as a CSV file (opens in Excel).
// It is table 4 of report.php, sent as a file instead of a web page.
require '../includes/db.php';
admin_only();

$month = date('Y-m', strtotime(($_GET['month'] ?? date('Y-m')) . '-01'));

$rows = run("SELECT f.fund_name,
                    (SELECT COALESCE(SUM(amount), 0) FROM donations
                     WHERE fund_id = f.fund_id AND DATE_FORMAT(donation_date, '%Y-%m') = ?) AS income,
                    (SELECT COALESCE(SUM(amount), 0) FROM expenses
                     WHERE fund_id = f.fund_id AND DATE_FORMAT(expense_date, '%Y-%m') = ?)
                  + (SELECT COALESCE(SUM(amount), 0) FROM salary_payments
                     WHERE fund_id = f.fund_id AND DATE_FORMAT(paid_on, '%Y-%m') = ?) AS spending
             FROM funds f
             ORDER BY f.fund_name", [$month, $month, $month]);

// These two lines tell the browser: this is a file to save, not a page to show
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="masjidly-' . $month . '.csv"');

$file = fopen('php://output', 'w');
fputcsv($file, ['Fund', 'Income', 'Spending', 'Left over'], ',', '"', '\\');
while ($r = mysqli_fetch_assoc($rows)) {
    fputcsv($file, [$r['fund_name'], $r['income'], $r['spending'], $r['income'] - $r['spending']], ',', '"', '\\');
}
