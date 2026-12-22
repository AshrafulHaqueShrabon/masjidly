<?php
// Feature 6: every salary paid to one staff member. Opened from the Staff page.
require '../includes/db.php';
admin_only();

$person = run_one("SELECT full_name, designation, monthly_salary, joining_date FROM users
                   WHERE user_id = ? AND role = 'staff'", [$_GET['staff_id'] ?? 0]);
if (!$person) {
    go('staff.php', 'That staff member was not found.', 'error');
}

// users again, this time to get the name of the admin who paid
$payments = run("SELECT DATE_FORMAT(p.salary_month, '%M %Y') AS month, p.paid_on, f.fund_name,
                        admin.full_name AS paid_by, p.amount
                 FROM salary_payments p
                 JOIN funds f     ON f.fund_id = p.fund_id
                 JOIN users admin ON admin.user_id = p.paid_by
                 WHERE p.staff_id = ?
                 ORDER BY p.salary_month DESC", [$_GET['staff_id']]);

$title = 'Salary history';
require '../includes/header.php';
?>
<h1><?= e($person['full_name']) ?></h1>
<p><?= e(label($person['designation'])) ?>, <?= money($person['monthly_salary']) ?> a month,
  joined <?= e($person['joining_date']) ?>. <a href="staff.php">Back to staff</a></p>
<table>
  <tr><th>Salary for</th><th>Paid on</th><th>Paid from</th><th>Paid by</th><th class="number">Amount</th></tr>
  <?php $total = 0; ?>
  <?php while ($p = mysqli_fetch_assoc($payments)): $total += $p['amount']; ?>
    <tr>
      <td><?= e($p['month']) ?></td>
      <td><?= e($p['paid_on']) ?></td>
      <td><?= e($p['fund_name']) ?></td>
      <td><?= e($p['paid_by']) ?></td>
      <td class="number"><?= money($p['amount']) ?></td>
    </tr>
  <?php endwhile; ?>
  <tr class="total"><td colspan="4"><?= mysqli_num_rows($payments) ?> months paid</td><td class="number"><?= money($total) ?></td></tr>
</table>
<?php require '../includes/footer.php'; ?>
