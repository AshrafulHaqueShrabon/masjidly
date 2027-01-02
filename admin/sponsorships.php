<?php
// Feature 8: every iftar pledge. "Mark paid" turns a pledge into a donation to the Ramadan Iftar fund.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['sponsorship_id'];

    if ($_POST['action'] === 'cancel') {
        run("UPDATE iftar_sponsorships SET status = 'cancelled' WHERE sponsorship_id = ? AND status = 'pledged'", [$id]);
        go('sponsorships.php', 'Pledge cancelled.');
    }

    if ($_POST['action'] === 'paid') {
        $donor = $_POST['donor_id'] === '' ? null : $_POST['donor_id'];   // empty -> NULL = anonymous

        // Two tables change together, so this is one transaction: both are saved, or neither.
        mysqli_begin_transaction($conn);
        try {
            // 1. Read the pledge. FOR UPDATE locks the row, so it cannot be paid twice at once.
            $pledge = run_one("SELECT s.pledged_amount, r.hijri_year, r.day_number
                               FROM iftar_sponsorships s
                               JOIN ramadan_days r ON r.day_id = s.day_id
                               WHERE s.sponsorship_id = ? AND s.status = 'pledged'
                               FOR UPDATE", [$id]);
            if (!$pledge) {
                throw new Exception('This pledge is not waiting for payment.');
            }
            // 2. Save the money as a donation
            $fund = run_one("SELECT fund_id FROM funds WHERE fund_name = 'Ramadan Iftar' AND is_active = 1");
            if (!$fund) {
                throw new Exception('There is no active fund called Ramadan Iftar.');
            }
            run("INSERT INTO donations (donor_id, fund_id, amount, method, donation_type, donation_date, note, recorded_by)
                 VALUES (?, ?, ?, ?, 'iftar_sponsorship', CURDATE(), ?, ?)",
                [$donor, $fund['fund_id'], $pledge['pledged_amount'], $_POST['method'],
                 'Iftar sponsorship, Ramadan ' . $pledge['hijri_year'] . ' day ' . $pledge['day_number'],
                 $_SESSION['user_id']]);
            // 3. Link the pledge to that donation
            run("UPDATE iftar_sponsorships SET status = 'paid', donation_id = ? WHERE sponsorship_id = ?",
                [mysqli_insert_id($conn), $id]);
            mysqli_commit($conn);
        } catch (Exception $ex) {
            mysqli_rollback($conn);   // undo everything
            go('sponsorships.php', 'Nothing was saved. ' . $ex->getMessage(), 'error');
        }
        go('sponsorships.php', 'Paid. The money is in the Ramadan Iftar fund.');
    }
}

$year = $_GET['year'] ?? run_one("SELECT MAX(hijri_year) AS y FROM ramadan_days")['y'];
$years = run("SELECT DISTINCT hijri_year FROM ramadan_days ORDER BY hijri_year DESC");

// users is joined twice: u is who paid (from the linked donation), p is the account that pledged
$pledges = run("SELECT s.sponsorship_id, r.day_number, r.greg_date, s.people_covered, s.pledged_amount, s.status,
                       s.donation_id, COALESCE(u.full_name, 'Anonymous') AS paid_by,
                       s.pledged_by, p.full_name AS pledger, p.email AS pledger_email
                FROM iftar_sponsorships s
                JOIN ramadan_days r   ON r.day_id = s.day_id
                LEFT JOIN donations d ON d.donation_id = s.donation_id
                LEFT JOIN users u     ON u.user_id = d.donor_id
                LEFT JOIN users p     ON p.user_id = s.pledged_by
                WHERE r.hijri_year = ?
                ORDER BY r.day_number, s.sponsorship_id", [$year]);
$people = run("SELECT user_id, full_name FROM users ORDER BY full_name");

$title = 'Iftar pledges';
require '../includes/header.php';
?>
<h1>Iftar pledges</h1>
<form method="get" class="filter">
  <label>Ramadan
    <select name="year">
      <?php while ($y = mysqli_fetch_assoc($years)): ?>
        <option <?= $y['hijri_year'] == $year ? 'selected' : '' ?>><?= e($y['hijri_year']) ?></option>
      <?php endwhile; ?>
    </select></label>
  <button type="submit">Show</button>
</form>

<?php if (mysqli_num_rows($pledges) === 0): ?>
  <p>No pledges for this Ramadan yet. To pledge for a day, open the <a href="../iftar_calendar.php">Iftar calendar</a>. The pledge then appears here.</p>
<?php else: ?>
<table>
  <tr><th>Day</th><th>Date</th><th>Pledged by</th><th class="number">People</th><th class="number">Amount</th><th>Status</th><th>Who paid, and how</th></tr>
  <?php while ($p = mysqli_fetch_assoc($pledges)): ?>
    <tr>
      <td><?= e($p['day_number']) ?></td>
      <td class="nowrap"><?= e($p['greg_date']) ?></td>
      <td><?= e($p['pledger'] ?? 'Not recorded') ?><br><small><?= e($p['pledger_email']) ?></small></td>
      <td class="number"><?= e($p['people_covered']) ?></td>
      <td class="number"><?= money($p['pledged_amount']) ?></td>
      <td><span class="badge <?= e($p['status']) ?>"><?= e(label($p['status'])) ?></span></td>
      <td>
        <?php if ($p['status'] === 'paid'): ?>
          <?= e($p['paid_by']) ?>, <a href="../receipt.php?id=<?= e($p['donation_id']) ?>">receipt</a>
        <?php elseif ($p['status'] === 'pledged'): ?>
          <form method="post" class="row-form">
            <input type="hidden" name="action" value="paid">
            <input type="hidden" name="sponsorship_id" value="<?= e($p['sponsorship_id']) ?>">
            <select name="donor_id" aria-label="Who paid">
              <option value="">Anonymous</option>
              <?php foreach ($people as $u): // foreach, because the same list is used on every row ?>
                <option value="<?= e($u['user_id']) ?>" <?= $u['user_id'] == $p['pledged_by'] ? 'selected' : '' ?>><?= e($u['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="method" aria-label="Method">
              <option value="cash">Cash</option>
              <option value="bkash">bKash</option>
              <option value="nagad">Nagad</option>
              <option value="bank">Bank</option>
            </select>
            <button type="submit">Mark paid</button>
          </form>
          <form method="post" class="row-form" onsubmit="return confirm('Cancel this pledge?')">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="sponsorship_id" value="<?= e($p['sponsorship_id']) ?>">
            <button type="submit" class="delete">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
<?php endif; ?>
<?php require '../includes/footer.php'; ?>
