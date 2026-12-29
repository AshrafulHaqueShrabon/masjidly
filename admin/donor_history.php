<?php
// Feature 3: find a donor and see every gift, all donors, and the donors who gave more than average.
require '../includes/db.php';
admin_only();

// 1. Search by name or phone: donor_history.php?search=nusrat
$search = $_GET['search'] ?? '';
$people = $search === '' ? null : run("SELECT user_id, full_name, phone, email FROM users
                                       WHERE full_name LIKE ? OR phone LIKE ?
                                       ORDER BY full_name", ["%$search%", "%$search%"]);

// 2. One donor's gifts: donor_history.php?user_id=3
$donor = isset($_GET['user_id'])
       ? run_one("SELECT user_id, full_name, phone, email FROM users WHERE user_id = ?", [$_GET['user_id']])
       : null;
$gifts = $donor ? run("SELECT d.donation_id, d.donation_date, f.fund_name, d.method, d.amount
                       FROM donations d
                       JOIN funds f ON f.fund_id = d.fund_id
                       WHERE d.donor_id = ?
                       ORDER BY d.donation_date DESC", [$donor['user_id']]) : null;

// 3. Everyone who has given at least once. Anonymous gifts have no donor_id, so the JOIN leaves them out.
$all = run("SELECT u.user_id, u.full_name, COUNT(*) AS gifts, SUM(d.amount) AS total
            FROM users u
            JOIN donations d ON d.donor_id = u.user_id
            GROUP BY u.user_id, u.full_name
            ORDER BY u.full_name");

// 4. Donors whose total is above the average donor's total (HAVING with a nested query)
$above = run("SELECT u.user_id, u.full_name, COUNT(*) AS gifts, SUM(d.amount) AS total
              FROM users u
              JOIN donations d ON d.donor_id = u.user_id
              GROUP BY u.user_id, u.full_name
              HAVING SUM(d.amount) > (SELECT AVG(donor_total)
                                      FROM (SELECT SUM(amount) AS donor_total
                                            FROM donations
                                            WHERE donor_id IS NOT NULL
                                            GROUP BY donor_id) AS totals)
              ORDER BY total DESC");

$title = 'Donor history';
require '../includes/header.php';
?>
<h1>Donor history</h1>
<form method="get" class="filter">
  <label>Name or phone <input type="search" name="search" value="<?= e($search) ?>" required></label>
  <button type="submit">Search</button>
</form>

<?php if ($people): ?>
  <p><?= mysqli_num_rows($people) ?> people found.</p>
  <ul>
    <?php while ($p = mysqli_fetch_assoc($people)): ?>
      <li><a href="donor_history.php?user_id=<?= e($p['user_id']) ?>"><?= e($p['full_name']) ?></a>
        <?= e($p['phone']) ?>, <?= e($p['email']) ?></li>
    <?php endwhile; ?>
  </ul>
<?php endif; ?>

<?php if ($donor): ?>
  <h2><?= e($donor['full_name']) ?></h2>
  <p><?= e($donor['phone']) ?>, <?= e($donor['email']) ?>.
    <a href="../statement.php?user_id=<?= e($donor['user_id']) ?>">Yearly statement</a></p>
  <table>
    <tr><th>Date</th><th>Fund</th><th>Method</th><th class="number">Amount</th><th></th></tr>
    <?php $total = 0; ?>
    <?php while ($g = mysqli_fetch_assoc($gifts)): $total += $g['amount']; ?>
      <tr>
        <td><?= e($g['donation_date']) ?></td>
        <td><?= e($g['fund_name']) ?></td>
        <td><?= e(label($g['method'])) ?></td>
        <td class="number"><?= money($g['amount']) ?></td>
        <td><a href="../receipt.php?id=<?= e($g['donation_id']) ?>">Receipt</a></td>
      </tr>
    <?php endwhile; ?>
    <tr class="total"><td colspan="3"><?= mysqli_num_rows($gifts) ?> gifts</td><td class="number"><?= money($total) ?></td><td></td></tr>
  </table>
<?php endif; ?>

<h2>All donors</h2>
<p>Donations saved as anonymous have no name, so they are not listed here.</p>
<table>
  <tr><th>Donor</th><th class="number">Gifts</th><th class="number">Total given</th></tr>
  <?php while ($a = mysqli_fetch_assoc($all)): ?>
    <tr>
      <td><a href="donor_history.php?user_id=<?= e($a['user_id']) ?>"><?= e($a['full_name']) ?></a></td>
      <td class="number"><?= e($a['gifts']) ?></td>
      <td class="number"><?= money($a['total']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<h2>Donors who gave more than the average donor</h2>
<table>
  <tr><th>Donor</th><th class="number">Gifts</th><th class="number">Total given</th></tr>
  <?php while ($a = mysqli_fetch_assoc($above)): ?>
    <tr>
      <td><a href="donor_history.php?user_id=<?= e($a['user_id']) ?>"><?= e($a['full_name']) ?></a></td>
      <td class="number"><?= e($a['gifts']) ?></td>
      <td class="number"><?= money($a['total']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
