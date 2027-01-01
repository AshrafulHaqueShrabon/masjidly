<?php
// Feature 2: every donation, filtered by date and fund.
require '../includes/db.php';
admin_only();

// The filters come from the address: donations.php?from=2026-10-01&to=2026-10-31&fund_id=1
$from    = $_GET['from'] ?? date('Y-01-01');   // the start of this year
$to      = $_GET['to'] ?? date('Y-m-d');
$fund_id = $_GET['fund_id'] ?? 0;              // 0 = all funds

$donations = run("SELECT d.donation_id, CONCAT('MSJ-', LPAD(d.donation_id, 6, '0')) AS receipt_no,
                         d.donation_date, COALESCE(u.full_name, 'Anonymous') AS donor,
                         f.fund_name, d.method, d.donation_type, d.amount
                  FROM donations d
                  JOIN funds f      ON f.fund_id = d.fund_id
                  LEFT JOIN users u ON u.user_id = d.donor_id
                  WHERE d.donation_date BETWEEN ? AND ?
                    AND (? = 0 OR d.fund_id = ?)
                  ORDER BY d.donation_date DESC, d.donation_id DESC", [$from, $to, $fund_id, $fund_id]);
$funds = run("SELECT fund_id, fund_name FROM funds ORDER BY fund_name");

$title = 'Donations';
require '../includes/header.php';
?>
<h1>Donations</h1>
<p><a class="button" href="donation_add.php">Record a donation</a></p>

<form method="get" class="filter">
  <label>From <input type="date" name="from" value="<?= e($from) ?>" required></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>" required></label>
  <label>Fund
    <select name="fund_id">
      <option value="0">All funds</option>
      <?php while ($f = mysqli_fetch_assoc($funds)): ?>
        <option value="<?= e($f['fund_id']) ?>" <?= $f['fund_id'] == $fund_id ? 'selected' : '' ?>><?= e($f['fund_name']) ?></option>
      <?php endwhile; ?>
    </select></label>
  <button type="submit">Show</button>
</form>

<table>
  <tr><th>Receipt</th><th>Date</th><th>Donor</th><th>Fund</th><th>Method</th><th>Type</th><th class="number">Amount</th></tr>
  <?php $total = 0; ?>
  <?php while ($d = mysqli_fetch_assoc($donations)): $total += $d['amount']; ?>
    <tr>
      <td><a href="../receipt.php?id=<?= e($d['donation_id']) ?>"><?= e($d['receipt_no']) ?></a></td>
      <td><?= e($d['donation_date']) ?></td>
      <td><?= e($d['donor']) ?></td>
      <td><?= e($d['fund_name']) ?></td>
      <td><?= e(label($d['method'])) ?></td>
      <td><?= e(label($d['donation_type'])) ?></td>
      <td class="number"><?= money($d['amount']) ?></td>
    </tr>
  <?php endwhile; ?>
  <tr class="total"><td colspan="6"><?= mysqli_num_rows($donations) ?> donations</td><td class="number"><?= money($total) ?></td></tr>
</table>
<?php require '../includes/footer.php'; ?>
