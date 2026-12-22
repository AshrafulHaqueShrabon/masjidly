<?php
// Feature 3: the logged-in user's own donations and yearly totals.
require '../includes/db.php';
login_only();

$me = $_SESSION['user_id'];   // from the session, so nobody can ask for someone else's list

$donations = run("SELECT d.donation_id, d.donation_date, f.fund_name, d.method, d.amount
                  FROM donations d
                  JOIN funds f ON f.fund_id = d.fund_id
                  WHERE d.donor_id = ?
                  ORDER BY d.donation_date DESC", [$me]);

$yearly = run("SELECT YEAR(d.donation_date) AS year, f.fund_name, COUNT(*) AS gifts, SUM(d.amount) AS total
               FROM donations d
               JOIN funds f ON f.fund_id = d.fund_id
               WHERE d.donor_id = ?
               GROUP BY YEAR(d.donation_date), f.fund_id, f.fund_name
               ORDER BY year DESC, total DESC", [$me]);

$title = 'My donations';
require '../includes/header.php';
?>
<h1>My donations</h1>
<?php if (mysqli_num_rows($donations) === 0): ?>
  <p>No donations are recorded in your name yet.</p>
<?php else: ?>
  <h2>Totals by year and fund</h2>
  <table>
    <tr><th>Year</th><th>Fund</th><th class="number">Gifts</th><th class="number">Total</th><th></th></tr>
    <?php while ($y = mysqli_fetch_assoc($yearly)): ?>
      <tr>
        <td><?= e($y['year']) ?></td>
        <td><?= e($y['fund_name']) ?></td>
        <td class="number"><?= e($y['gifts']) ?></td>
        <td class="number"><?= money($y['total']) ?></td>
        <td><a href="../statement.php?year=<?= e($y['year']) ?>">Statement for <?= e($y['year']) ?></a></td>
      </tr>
    <?php endwhile; ?>
  </table>

  <h2>Every gift</h2>
  <table>
    <tr><th>Date</th><th>Fund</th><th>Method</th><th class="number">Amount</th><th></th></tr>
    <?php while ($d = mysqli_fetch_assoc($donations)): ?>
      <tr>
        <td><?= e($d['donation_date']) ?></td>
        <td><?= e($d['fund_name']) ?></td>
        <td><?= e(label($d['method'])) ?></td>
        <td class="number"><?= money($d['amount']) ?></td>
        <td><a href="../receipt.php?id=<?= e($d['donation_id']) ?>">Receipt</a></td>
      </tr>
    <?php endwhile; ?>
  </table>
<?php endif; ?>
<?php require '../includes/footer.php'; ?>
