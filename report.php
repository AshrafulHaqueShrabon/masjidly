<?php
// Feature 9: the public transparency report. It only reads data, nothing is changed here.
require 'includes/db.php';

$year  = (int) ($_GET['year'] ?? date('Y'));      // for table 3
$month = $_GET['month'] ?? date('Y-m');           // for table 4, for example 2026-10

// 1. Every fund's balance, from the fund_balances view
$balances = run("SELECT fund_name, total_in, total_out, balance FROM fund_balances ORDER BY balance DESC");

// 2. Last 12 months. UNION ALL puts donations, expenses and salaries into one long list:
//    money_in is filled for donations, money_out for the other two.
$monthly = run("SELECT DATE_FORMAT(t.date, '%Y-%m') AS month,
                       SUM(t.money_in) AS income, SUM(t.money_out) AS spending
                FROM (SELECT donation_date AS date, amount AS money_in, 0 AS money_out FROM donations
                      UNION ALL
                      SELECT expense_date, 0, amount FROM expenses
                      UNION ALL
                      SELECT paid_on, 0, amount FROM salary_payments) AS t
                WHERE t.date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 11 MONTH)
                GROUP BY DATE_FORMAT(t.date, '%Y-%m')
                ORDER BY month");

// 3. The five categories that cost the most in one year
$top = run("SELECT c.category_name, COUNT(*) AS bills, SUM(e.amount) AS total
            FROM expenses e
            JOIN expense_categories c ON c.category_id = e.category_id
            WHERE YEAR(e.expense_date) = ?
            GROUP BY c.category_id, c.category_name
            ORDER BY total DESC
            LIMIT 5", [$year]);

// 4. One month, fund by fund (admin/report_csv.php downloads the same table)
$per_fund = run("SELECT f.fund_name,
                        (SELECT COALESCE(SUM(amount), 0) FROM donations
                         WHERE fund_id = f.fund_id AND DATE_FORMAT(donation_date, '%Y-%m') = ?) AS income,
                        (SELECT COALESCE(SUM(amount), 0) FROM expenses
                         WHERE fund_id = f.fund_id AND DATE_FORMAT(expense_date, '%Y-%m') = ?)
                      + (SELECT COALESCE(SUM(amount), 0) FROM salary_payments
                         WHERE fund_id = f.fund_id AND DATE_FORMAT(paid_on, '%Y-%m') = ?) AS spending
                 FROM funds f
                 ORDER BY f.fund_name", [$month, $month, $month]);

$title = 'Transparency report';
require 'includes/header.php';
?>
<h1>Transparency report</h1>
<p>Where the mosque's money comes from and where it goes.</p>
<button class="no-print" type="button" onclick="window.print()">Print</button>

<h2>1. Fund balances</h2>
<table>
  <tr><th>Fund</th><th class="number">Money in</th><th class="number">Money out</th><th class="number">Balance</th></tr>
  <?php $in = 0; $out = 0; ?>
  <?php while ($b = mysqli_fetch_assoc($balances)): $in += $b['total_in']; $out += $b['total_out']; ?>
    <tr>
      <td><?= e($b['fund_name']) ?></td>
      <td class="number"><?= money($b['total_in']) ?></td>
      <td class="number"><?= money($b['total_out']) ?></td>
      <td class="number"><?= money($b['balance']) ?></td>
    </tr>
  <?php endwhile; ?>
  <tr class="total">
    <td>All funds</td><td class="number"><?= money($in) ?></td>
    <td class="number"><?= money($out) ?></td><td class="number"><?= money($in - $out) ?></td>
  </tr>
</table>

<h2>2. The last 12 months</h2>
<table>
  <tr><th>Month</th><th class="number">Income</th><th class="number">Spending</th><th class="number">Left over</th></tr>
  <?php while ($m = mysqli_fetch_assoc($monthly)): ?>
    <tr>
      <td><?= e($m['month']) ?></td>
      <td class="number"><?= money($m['income']) ?></td>
      <td class="number"><?= money($m['spending']) ?></td>
      <td class="number"><?= money($m['income'] - $m['spending']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<h2>3. Top five expense categories in <?= $year ?></h2>
<form method="get" class="filter">
  <input type="hidden" name="month" value="<?= e($month) ?>">
  <label>Year <input type="number" name="year" min="2000" max="<?= date('Y') ?>" value="<?= $year ?>"></label>
  <button type="submit">Show</button>
</form>
<table>
  <tr><th>Category</th><th class="number">Bills</th><th class="number">Total</th></tr>
  <?php while ($t = mysqli_fetch_assoc($top)): ?>
    <tr>
      <td><?= e($t['category_name']) ?></td>
      <td class="number"><?= e($t['bills']) ?></td>
      <td class="number"><?= money($t['total']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<h2>4. Fund by fund in <?= e($month) ?></h2>
<form method="get" class="filter">
  <input type="hidden" name="year" value="<?= $year ?>">
  <label>Month <input type="month" name="month" max="<?= date('Y-m') ?>" value="<?= e($month) ?>"></label>
  <button type="submit">Show</button>
  <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
    <a href="admin/report_csv.php?month=<?= e($month) ?>">Download CSV (opens in Excel)</a>
  <?php endif; ?>
</form>
<table>
  <tr><th>Fund</th><th class="number">Income</th><th class="number">Spending</th></tr>
  <?php while ($p = mysqli_fetch_assoc($per_fund)): ?>
    <tr>
      <td><?= e($p['fund_name']) ?></td>
      <td class="number"><?= money($p['income']) ?></td>
      <td class="number"><?= money($p['spending']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require 'includes/footer.php'; ?>
