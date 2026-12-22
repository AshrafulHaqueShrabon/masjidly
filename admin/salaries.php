<?php
// Feature 6: pay each active staff member once a month, from a fund that has enough money.
// The database stops a double payment: PRIMARY KEY (staff_id, salary_month).
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back  = 'salaries.php?month=' . urlencode($_POST['month']);
    $staff = run_one("SELECT full_name, monthly_salary FROM users
                      WHERE user_id = ? AND role = 'staff' AND is_active = 1", [$_POST['staff_id']]);
    $fund  = run_one("SELECT fund_name, balance FROM fund_balances WHERE fund_id = ?", [$_POST['fund_id']]);

    if (!$staff || !$fund || $_POST['month'] === '' || $_POST['month'] > date('Y-m')) {
        go('salaries.php', 'Choose an active staff member, a fund and a month that is not in the future.', 'error');
    }
    if ($staff['monthly_salary'] > $fund['balance']) {
        go($back, 'Not enough money in ' . $fund['fund_name'] . '. It has ' . money($fund['balance']) . '.', 'error');
    }
    try {
        run("INSERT INTO salary_payments (staff_id, salary_month, fund_id, amount, paid_on, paid_by)
             VALUES (?, ?, ?, ?, CURDATE(), ?)",
            [$_POST['staff_id'], $_POST['month'] . '-01', $_POST['fund_id'], $staff['monthly_salary'], $_SESSION['user_id']]);
    } catch (mysqli_sql_exception $ex) {
        go($back, $staff['full_name'] . ' is already paid for that month.', 'error');
    }
    go($back, 'Salary paid to ' . $staff['full_name'] . '.');
}

// The month to show, for example 2026-10. salary_month stores it as 2026-10-01.
$month = $_GET['month'] ?? date('Y-m', strtotime('first day of last month'));
$first = $month . '-01';

// Active staff with no payment for this month (NOT EXISTS)
$unpaid = run("SELECT u.user_id, u.full_name, u.designation, u.monthly_salary
               FROM users u
               WHERE u.role = 'staff' AND u.is_active = 1 AND u.joining_date <= LAST_DAY(?)
                 AND NOT EXISTS (SELECT 1 FROM salary_payments p
                                 WHERE p.staff_id = u.user_id AND p.salary_month = ?)
               ORDER BY u.full_name", [$first, $first]);

$paid = run("SELECT u.full_name, f.fund_name, p.paid_on, p.amount
             FROM salary_payments p
             JOIN users u ON u.user_id = p.staff_id
             JOIN funds f ON f.fund_id = p.fund_id
             WHERE p.salary_month = ?
             ORDER BY u.full_name", [$first]);

$monthly = run("SELECT DATE_FORMAT(salary_month, '%Y-%m') AS month, COUNT(*) AS people, SUM(amount) AS total
                FROM salary_payments
                GROUP BY salary_month
                ORDER BY salary_month DESC");

$funds = run("SELECT fund_id, fund_name, balance FROM fund_balances WHERE is_active = 1 ORDER BY fund_name");

$title = 'Salaries';
require '../includes/header.php';
?>
<h1>Salaries</h1>
<form method="get" class="filter">
  <label>Month <input type="month" name="month" max="<?= date('Y-m') ?>" value="<?= e($month) ?>" required></label>
  <button type="submit">Show</button>
</form>

<h2>Not paid yet for <?= e($month) ?></h2>
<?php if (mysqli_num_rows($unpaid) === 0): ?>
  <p>Everyone is paid for this month.</p>
<?php else: ?>
  <table>
    <tr><th>Name</th><th>Designation</th><th class="number">Salary</th><th>Pay from</th></tr>
    <?php while ($s = mysqli_fetch_assoc($unpaid)): ?>
      <tr>
        <td><?= e($s['full_name']) ?></td>
        <td><?= e(label($s['designation'])) ?></td>
        <td class="number"><?= money($s['monthly_salary']) ?></td>
        <td>
          <form method="post" class="row-form">
            <input type="hidden" name="staff_id" value="<?= e($s['user_id']) ?>">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <select name="fund_id" aria-label="Fund">
              <?php foreach ($funds as $f): // foreach, because the same list is used on every row ?>
                <option value="<?= e($f['fund_id']) ?>" <?= $f['fund_name'] === 'General Fund' ? 'selected' : '' ?>><?= e($f['fund_name']) ?> (<?= money($f['balance']) ?>)</option>
              <?php endforeach; ?>
            </select>
            <button type="submit">Pay</button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
<?php endif; ?>

<h2>Paid for <?= e($month) ?></h2>
<table>
  <tr><th>Name</th><th>Paid from</th><th>Paid on</th><th class="number">Amount</th></tr>
  <?php while ($p = mysqli_fetch_assoc($paid)): ?>
    <tr>
      <td><?= e($p['full_name']) ?></td>
      <td><?= e($p['fund_name']) ?></td>
      <td><?= e($p['paid_on']) ?></td>
      <td class="number"><?= money($p['amount']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<h2>Salary totals per month</h2>
<table>
  <tr><th>Month</th><th class="number">People paid</th><th class="number">Total</th></tr>
  <?php while ($m = mysqli_fetch_assoc($monthly)): ?>
    <tr>
      <td><a href="salaries.php?month=<?= e($m['month']) ?>"><?= e($m['month']) ?></a></td>
      <td class="number"><?= e($m['people']) ?></td>
      <td class="number"><?= money($m['total']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
