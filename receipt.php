<?php
// Feature 2: one donation receipt, ready to print.
// Admins can open any receipt; everyone else only their own.
require 'includes/db.php';
login_only();

// users is joined twice: once for the donor, once for the admin who recorded it.
// The receipt number is not stored. It is built from donation_id: 102 -> MSJ-000102
$r = run_one("SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no,
                     DATE_FORMAT(d.donation_date, '%d %M %Y') AS date,
                     d.amount, d.method, d.donation_type, d.note, d.address, d.donor_id,
                     COALESCE(donor.full_name, 'Anonymous') AS donor_name, donor.phone,
                     f.fund_name, admin.full_name AS received_by
              FROM donations d
              LEFT JOIN users donor ON donor.user_id = d.donor_id
              JOIN users admin      ON admin.user_id = d.recorded_by
              JOIN funds f          ON f.fund_id = d.fund_id
              WHERE d.donation_id = ?", [$_GET['id'] ?? 0]);

if (!$r || ($_SESSION['role'] !== 'admin' && $r['donor_id'] != $_SESSION['user_id'])) {
    go('/masjidly/index.php', 'Receipt not found.', 'error');
}

$title = 'Receipt ' . $r['receipt_no'];
require 'includes/header.php';
?>
<div class="card receipt">
  <h1>Donation receipt</h1>
  <table>
    <tr><th>Receipt no.</th><td><?= e($r['receipt_no']) ?></td></tr>
    <tr><th>Received from</th><td><?= e($r['donor_name']) ?> <?= e($r['phone']) ?></td></tr>
    <tr><th>Address</th><td><?= e($r['address']) ?></td></tr>
    <tr><th>Fund</th><td><?= e($r['fund_name']) ?></td></tr>
    <tr><th>Date</th><td><?= e($r['date']) ?></td></tr>
    <tr><th>Method</th><td><?= e(label($r['method'])) ?></td></tr>
    <tr><th>Type</th><td><?= e(label($r['donation_type'])) ?></td></tr>
    <tr><th>Note</th><td><?= e($r['note']) ?></td></tr>
    <tr><th>Amount</th><td><strong><?= money($r['amount']) ?></strong></td></tr>
    <tr><th>Received by</th><td><?= e($r['received_by']) ?></td></tr>
  </table>
  <button class="no-print" type="button" onclick="window.print()">Print</button>
</div>
<?php require 'includes/footer.php'; ?>
