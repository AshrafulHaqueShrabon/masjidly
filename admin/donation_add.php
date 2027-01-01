<?php
// Feature 2: record a donation, then open its receipt.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donor = $_POST['donor_id'] === '' ? null : $_POST['donor_id'];      // empty -> NULL = anonymous
    $fund  = run_one("SELECT fund_id FROM funds WHERE fund_id = ? AND is_active = 1", [$_POST['fund_id']]);

    if (!$fund) {
        go('donation_add.php', 'Choose an active fund.', 'error');
    }
    if ($_POST['amount'] <= 0 || $_POST['donation_date'] === '' || $_POST['donation_date'] > date('Y-m-d')) {
        go('donation_add.php', 'Enter an amount above zero and a date that is not in the future.', 'error');
    }
    if ($_POST['donation_type'] === 'jumuah_collection' && $donor !== null) {   // the box has no single giver
        go('donation_add.php', "A Jumu'ah collection has no donor. Choose Anonymous, or change the type to Regular.", 'error');
    }
    if ($_POST['amount'] > 99999999.99) {   // the largest amount DECIMAL(10,2) can hold
        go('donation_add.php', 'The amount is too large. The limit is ' . money(99999999.99) . '.', 'error');
    }
    run("INSERT INTO donations (donor_id, fund_id, amount, method, donation_type, donation_date, note, address, recorded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$donor, $_POST['fund_id'], $_POST['amount'], $_POST['method'], $_POST['donation_type'],
         $_POST['donation_date'], $_POST['note'], $_POST['address'], $_SESSION['user_id']]);
    go('../receipt.php?id=' . mysqli_insert_id($conn), 'Donation saved. This is its receipt.');
}

// Search the giver by name or phone. An empty search matches everyone.
$search = $_GET['search'] ?? '';
$people = run("SELECT user_id, full_name, phone FROM users
               WHERE full_name LIKE ? OR phone LIKE ?
               ORDER BY full_name", ["%$search%", "%$search%"]);
$funds = run("SELECT fund_id, fund_name FROM funds WHERE is_active = 1 ORDER BY fund_name");

$title = 'Record a donation';
require '../includes/header.php';
?>
<h1>Record a donation</h1>

<form method="get" class="filter">
  <label>Find the giver (name or phone) <input type="search" name="search" value="<?= e($search) ?>"></label>
  <button type="submit">Search</button>
</form>
<?php if ($search !== '' && mysqli_num_rows($people) === 0): ?>
  <div class="error">Nobody found for "<?= e($search) ?>". Check the spelling, or ask them to register first.
    If you save now, the donation will be anonymous.</div>
<?php endif; ?>

<div class="card">
  <form method="post">
    <label>Donor
      <select name="donor_id">
        <option value="">Anonymous / Jumu'ah box</option>
        <?php $first = $search !== '';   // after a search, select the first person found ?>
        <?php while ($p = mysqli_fetch_assoc($people)): ?>
          <option value="<?= e($p['user_id']) ?>" <?= $first ? 'selected' : '' ?>><?= e($p['full_name']) ?> (<?= e($p['phone']) ?>)</option>
          <?php $first = false; ?>
        <?php endwhile; ?>
      </select></label>
    <label>Fund
      <select name="fund_id" required>
        <?php while ($f = mysqli_fetch_assoc($funds)): ?>
          <option value="<?= e($f['fund_id']) ?>"><?= e($f['fund_name']) ?></option>
        <?php endwhile; ?>
      </select></label>
    <label>Amount (Tk) <input type="number" name="amount" min="1" step="0.01" required></label>
    <label>Method
      <select name="method">
        <option value="cash">Cash</option>
        <option value="bkash">bKash</option>
        <option value="nagad">Nagad</option>
        <option value="bank">Bank transfer</option>
      </select></label>
    <label>Type
      <select name="donation_type">
        <option value="regular">Regular</option>
        <option value="jumuah_collection">Jumu'ah collection</option>
      </select></label>
    <p>For an iftar sponsorship, open <a href="sponsorships.php">Iftar pledges</a> and click Mark paid. The donation is saved for you.</p>
    <label>Date <input type="date" name="donation_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
    <label>Note (optional) <input name="note" maxlength="255"></label>
    <label>Address for the receipt (optional) <input name="address" maxlength="255"></label>
    <div class="actions"><button type="submit">Save and open the receipt</button></div>
  </form>
</div>
<?php require '../includes/footer.php'; ?>
