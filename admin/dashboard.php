<?php
// admin/dashboard.php - shared groundwork: the first page an admin sees after logging in.
// It only reads data: a few totals, the fund balances, and links to every admin page.
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Balance of every active fund, from the fund_balances view (Part 3).
$funds = db_all("SELECT fund_name, total_in, total_out, balance
                 FROM fund_balances
                 WHERE is_active = 1
                 ORDER BY balance DESC");

// Money in and out since the 1st of this month.
$month_in = db_one("SELECT COUNT(*) AS gifts, COALESCE(SUM(amount), 0) AS total
                    FROM donations
                    WHERE donation_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$month_out = db_one("SELECT (SELECT COALESCE(SUM(amount), 0) FROM expenses
                             WHERE expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01'))
                          + (SELECT COALESCE(SUM(amount), 0) FROM salary_payments
                             WHERE paid_on >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS total");

// Iftar pledges that are promised but not paid yet.
$pledges = db_one("SELECT COUNT(*) AS pledges, COALESCE(SUM(pledged_amount), 0) AS total
                   FROM iftar_sponsorships
                   WHERE status = 'pledged'");

$all_funds = array_sum(array_column($funds, 'balance'));

// Extension 11 (Member 2): can the General Fund pay one month of salaries?
$alert = db_one("SELECT (SELECT balance FROM fund_balances
                         WHERE fund_name = 'General Fund') AS general_balance,
                        (SELECT COALESCE(SUM(monthly_salary), 0) FROM users
                         WHERE role = 'staff' AND is_active = 1) AS salary_bill");
$low_balance = $alert['general_balance'] !== null
            && (float) $alert['general_balance'] < (float) $alert['salary_bill'];

$page_title = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p class="lead">Assalamu alaikum, <?= e(current_user()['full_name']) ?>. Today is <?= date('l, j F Y') ?>.</p>
  </div>
  <div class="actions">
    <a class="btn" href="donation_add.php">Record a donation</a>
    <a class="btn btn-secondary" href="expense_add.php">Add an expense</a>
  </div>
</div>

<?php if ($low_balance): ?>
  <div class="flash warning">
    <strong>Low balance:</strong> the General Fund has <?= money($alert['general_balance']) ?>, but one month
    of salaries for active staff costs <?= money($alert['salary_bill']) ?>. Raise money before payday.
  </div>
<?php endif; ?>

<div class="tiles">
  <div class="tile">
    <div class="tile-label">Money in active funds</div>
    <div class="tile-value"><?= money($all_funds) ?></div>
    <div class="tile-note"><?= count($funds) ?> active funds</div>
  </div>
  <div class="tile">
    <div class="tile-label">Donations this month</div>
    <div class="tile-value"><?= money($month_in['total']) ?></div>
    <div class="tile-note"><?= (int) $month_in['gifts'] ?> gifts since the 1st</div>
  </div>
  <div class="tile warn">
    <div class="tile-label">Spent this month</div>
    <div class="tile-value"><?= money($month_out['total']) ?></div>
    <div class="tile-note">Expenses and salaries</div>
  </div>
  <div class="tile">
    <div class="tile-label">Iftar pledges to collect</div>
    <div class="tile-value"><?= (int) $pledges['pledges'] ?></div>
    <div class="tile-note"><?= money($pledges['total']) ?> promised</div>
  </div>
</div>

<div class="grid grid-2">
  <section>
    <h2 class="mt-0">Fund balances</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Fund</th><th class="num">Money in</th><th class="num">Money out</th><th class="num">Balance</th></tr>
        </thead>
        <tbody>
        <?php foreach ($funds as $f): ?>
          <tr>
            <td><?= e($f['fund_name']) ?></td>
            <td class="num"><?= money($f['total_in']) ?></td>
            <td class="num"><?= money($f['total_out']) ?></td>
            <td class="num"><strong><?= money($f['balance']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section>
    <h2 class="mt-0">Admin pages</h2>
    <div class="grid grid-2">
      <div class="card linkcard">
        <h2>Money in</h2>
        <div class="owner">Features 1 to 3 &middot; Member 1</div>
        <ul>
          <li><a href="funds.php">Funds</a></li>
          <li><a href="donation_add.php">Record a donation</a></li>
          <li><a href="donations.php">Donations</a></li>
          <li><a href="donor_history.php">Donor history</a></li>
        </ul>
      </div>
      <div class="card linkcard">
        <h2>Money out</h2>
        <div class="owner">Features 4 to 6 &middot; Member 2</div>
        <ul>
          <li><a href="expenses.php">Expenses</a></li>
          <li><a href="categories.php">Expense categories</a></li>
          <li><a href="staff.php">Staff</a></li>
          <li><a href="salaries.php">Salaries</a></li>
        </ul>
      </div>
      <div class="card linkcard">
        <h2>Mosque</h2>
        <div class="owner">Features 7 to 9 &middot; Member 3</div>
        <ul>
          <li><a href="jamaat.php">Jamaat times</a></li>
          <li><a href="programs.php">Programs and notices</a></li>
          <li><a href="ramadan.php">Ramadan days</a></li>
          <li><a href="sponsorships.php">Iftar pledges</a></li>
        </ul>
      </div>
      <div class="card linkcard">
        <h2>Accounts</h2>
        <div class="owner">Shared</div>
        <ul>
          <li><a href="users.php">Users and roles</a></li>
          <li><a href="../report.php">Public report</a></li>
          <li><a href="../fund_progress.php">Fund progress</a></li>
        </ul>
      </div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
