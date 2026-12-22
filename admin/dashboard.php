<?php
// The first page an admin sees: totals, the low-balance alert (feature 11) and fund balances.
require '../includes/db.php';
admin_only();

// Money in and out since the 1st of this month
$month = run_one("SELECT
    (SELECT COALESCE(SUM(amount), 0) FROM donations
     WHERE donation_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS money_in,
    (SELECT COALESCE(SUM(amount), 0) FROM expenses
     WHERE expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01'))
  + (SELECT COALESCE(SUM(amount), 0) FROM salary_payments
     WHERE paid_on >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS money_out");

$total   = run_one("SELECT SUM(balance) AS balance FROM fund_balances");
$pledges = run_one("SELECT COUNT(*) AS how_many, COALESCE(SUM(pledged_amount), 0) AS total
                    FROM iftar_sponsorships WHERE status = 'pledged'");

// Can the General Fund pay one month of salaries?
$general  = run_one("SELECT balance FROM fund_balances WHERE fund_name = 'General Fund'")['balance'] ?? 0;
$salaries = run_one("SELECT COALESCE(SUM(monthly_salary), 0) AS total FROM users
                     WHERE role = 'staff' AND is_active = 1")['total'];

$funds = run("SELECT fund_name, total_in, total_out, balance FROM fund_balances ORDER BY balance DESC");

$title = 'Dashboard';
require '../includes/header.php';
?>
<h1>Dashboard</h1>

<?php if ($general < $salaries): ?>
  <div class="error"><strong>Low balance:</strong> the General Fund has <?= money($general) ?>,
    but one month of salaries costs <?= money($salaries) ?>.</div>
<?php endif; ?>

<div class="boxes">
  <div class="card">Money in all funds <strong><?= money($total['balance']) ?></strong></div>
  <div class="card">Donations this month <strong><?= money($month['money_in']) ?></strong></div>
  <div class="card">Spent this month <strong><?= money($month['money_out']) ?></strong></div>
  <div class="card"><?= e($pledges['how_many']) ?> iftar pledges to collect <strong><?= money($pledges['total']) ?></strong></div>
</div>

<h2>Fund balances</h2>
<table>
  <tr><th>Fund</th><th class="number">Money in</th><th class="number">Money out</th><th class="number">Balance</th></tr>
  <?php while ($f = mysqli_fetch_assoc($funds)): ?>
    <tr>
      <td><?= e($f['fund_name']) ?></td>
      <td class="number"><?= money($f['total_in']) ?></td>
      <td class="number"><?= money($f['total_out']) ?></td>
      <td class="number"><strong><?= money($f['balance']) ?></strong></td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
