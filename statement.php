<?php
// Feature 10: a printable statement of everything one donor gave in one year.
// Members see their own; admins can open anyone's with ?user_id=
require 'includes/db.php';
login_only();

$user_id = $_SESSION['user_id'];
if ($_SESSION['role'] === 'admin' && isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];
}
$year = (int) ($_GET['year'] ?? date('Y'));

$donor = run_one("SELECT full_name, phone, email FROM users WHERE user_id = ?", [$user_id]);
if (!$donor) {
    go('/masjidly/index.php', 'That user was not found.', 'error');
}

// Total given to each fund that year
$per_fund = run("SELECT f.fund_name, COUNT(*) AS gifts, SUM(d.amount) AS total
                 FROM donations d
                 JOIN funds f ON f.fund_id = d.fund_id
                 WHERE d.donor_id = ? AND YEAR(d.donation_date) = ?
                 GROUP BY f.fund_id, f.fund_name
                 ORDER BY total DESC", [$user_id, $year]);

// Every gift that year
$gifts = run("SELECT CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no,
                     d.donation_date, f.fund_name, d.method, d.amount
              FROM donations d
              JOIN funds f ON f.fund_id = d.fund_id
              WHERE d.donor_id = ? AND YEAR(d.donation_date) = ?
              ORDER BY d.donation_date, d.donation_id", [$user_id, $year]);

$title = 'Statement ' . $year;
require 'includes/header.php';
?>
<form method="get" class="filter">
  <input type="hidden" name="user_id" value="<?= e($user_id) ?>">
  <label>Year <input type="number" name="year" min="2000" max="<?= date('Y') ?>" value="<?= $year ?>"></label>
  <button type="submit">Show</button>
</form>

<div class="card">
  <h1>Donation statement <?= $year ?></h1>
  <p><strong><?= e($donor['full_name']) ?></strong><br><?= e($donor['phone']) ?><br><?= e($donor['email']) ?></p>

  <h2>By fund</h2>
  <table>
    <tr><th>Fund</th><th class="number">Gifts</th><th class="number">Total</th></tr>
    <?php $total = 0; ?>
    <?php while ($p = mysqli_fetch_assoc($per_fund)): $total += $p['total']; ?>
      <tr>
        <td><?= e($p['fund_name']) ?></td>
        <td class="number"><?= e($p['gifts']) ?></td>
        <td class="number"><?= money($p['total']) ?></td>
      </tr>
    <?php endwhile; ?>
    <tr class="total"><td colspan="2">Total for <?= $year ?></td><td class="number"><?= money($total) ?></td></tr>
  </table>

  <h2>Every gift</h2>
  <table>
    <tr><th>Receipt</th><th>Date</th><th>Fund</th><th>Method</th><th class="number">Amount</th></tr>
    <?php while ($g = mysqli_fetch_assoc($gifts)): ?>
      <tr>
        <td><?= e($g['receipt_no']) ?></td>
        <td><?= e($g['donation_date']) ?></td>
        <td><?= e($g['fund_name']) ?></td>
        <td><?= e(label($g['method'])) ?></td>
        <td class="number"><?= money($g['amount']) ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
  <button class="no-print" type="button" onclick="window.print()">Print</button>
</div>
<?php require 'includes/footer.php'; ?>
