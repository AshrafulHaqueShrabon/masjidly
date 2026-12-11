<?php
// admin/funds.php - Feature 1 (Member 1): fund management.
require_once __DIR__ . '/../includes/init.php';
require_admin();

// ---------- Job 1: a button was pressed -> change the data, then reload ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $fund_id = (int) ($_POST['fund_id'] ?? 0);

    // Add a new fund, or save changes to an existing one
    if ($action === 'add' || $action === 'update') {
        $name        = trim($_POST['fund_name'] ?? '');
        $description = trim($_POST['description'] ?? '') ?: null;           // empty -> NULL
        $target_text = trim($_POST['target_amount'] ?? '');
        $target      = $target_text === '' ? null : (float) $target_text;   // empty -> NULL

        if ($name === '') {
            flash('error', 'Type a name for the fund.');
        } elseif ($target !== null && ($target <= 0 || $target > 9999999999)) {
            flash('error', 'The target must be more than zero, or left empty.');
        } else {
            try {
                if ($action === 'add') {
                    db_run("INSERT INTO funds (fund_name, description, target_amount)
                            VALUES (?, ?, ?)",
                           'ssd', [$name, $description, $target]);
                    flash('success', "Fund \"$name\" created.");
                } else {
                    db_run("UPDATE funds
                            SET fund_name = ?, description = ?, target_amount = ?
                            WHERE fund_id = ?",
                           'ssdi', [$name, $description, $target, $fund_id]);
                    flash('success', "Fund \"$name\" saved.");
                }
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() !== 1062) {   // 1062 = name already used
                    throw $ex;
                }
                flash('error', 'A fund with this name already exists.');
            }
        }
    }

    // Put a fund on the shelf (0) or bring it back (1)
    if ($action === 'active') {
        $is_active = (int) ($_POST['is_active'] ?? 0) === 1 ? 1 : 0;
        db_run("UPDATE funds SET is_active = ? WHERE fund_id = ?",
               'ii', [$is_active, $fund_id]);
        flash('success', $is_active ? 'Fund activated.' : 'Fund deactivated.');
    }

    // Delete, but only if no donation, expense or salary uses the fund
    if ($action === 'delete') {
        $stmt = db_run("DELETE FROM funds
                        WHERE fund_id = ?
                          AND NOT EXISTS (SELECT 1 FROM donations d       WHERE d.fund_id = funds.fund_id)
                          AND NOT EXISTS (SELECT 1 FROM expenses e        WHERE e.fund_id = funds.fund_id)
                          AND NOT EXISTS (SELECT 1 FROM salary_payments s WHERE s.fund_id = funds.fund_id)",
                       'i', [$fund_id]);
        if ($stmt->affected_rows === 0) {
            flash('error', 'This fund has transactions. Deactivate it instead.');
        } else {
            flash('success', 'Fund deleted.');
        }
    }

    redirect('funds.php');
}

// ---------- Job 2: read the data ----------
$funds = db_all("SELECT f.fund_id, f.fund_name, f.target_amount, f.is_active,
                        COUNT(d.donation_id)       AS donation_count,
                        COALESCE(SUM(d.amount), 0) AS raised
                 FROM funds f
                 LEFT JOIN donations d ON d.fund_id = f.fund_id
                 GROUP BY f.fund_id, f.fund_name, f.target_amount, f.is_active
                 ORDER BY f.is_active DESC, f.fund_name");

// If the address is funds.php?edit=3, load fund 3 into the form
$editing = null;
if (isset($_GET['edit'])) {
    $editing = db_one("SELECT fund_id, fund_name, description, target_amount, is_active
                       FROM funds
                       WHERE fund_id = ?", 'i', [(int) $_GET['edit']]);
}

// ---------- Job 3: show the page ----------
$page_title = 'Funds';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Funds</h1>
    <p class="lead">Every fund, how much it has raised, and whether it takes new donations.</p>
  </div>
</div>

<form method="post" class="card form-narrow">
  <h2 class="mt-0"><?= $editing ? 'Edit ' . e($editing['fund_name']) : 'New fund' ?></h2>
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <input type="hidden" name="fund_id" value="<?= (int) ($editing['fund_id'] ?? 0) ?>">

  <div class="field">
    <label for="fund_name">Name</label>
    <input id="fund_name" name="fund_name" maxlength="50" required
           value="<?= e($editing['fund_name'] ?? '') ?>">
  </div>
  <div class="field">
    <label for="description">Description</label>
    <textarea id="description" name="description" maxlength="255"
              placeholder="Optional"><?= e($editing['description'] ?? '') ?></textarea>
  </div>
  <div class="field">
    <label for="target_amount">Target (Tk)</label>
    <input type="number" id="target_amount" name="target_amount" min="0.01" max="9999999999" step="0.01"
           placeholder="Leave empty for no target"
           value="<?= e($editing['target_amount'] ?? '') ?>">
  </div>

  <button type="submit"><?= $editing ? 'Save changes' : 'Create fund' ?></button>
  <?php if ($editing): ?>
    <a class="btn btn-secondary" href="funds.php">Cancel</a>
  <?php endif; ?>
</form>

<h2>All funds</h2>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Fund</th><th class="num">Target</th><th class="num">Raised</th>
        <th class="num">Donations</th><th>Status</th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($funds as $f): ?>
      <tr>
        <td><?= e($f['fund_name']) ?></td>
        <td class="num"><?= $f['target_amount'] === null ? 'No target' : money($f['target_amount']) ?></td>
        <td class="num"><?= money($f['raised']) ?></td>
        <td class="num"><?= (int) $f['donation_count'] ?></td>
        <td>
          <?php if ($f['is_active']): ?>
            <span class="badge badge-green">active</span>
          <?php else: ?>
            <span class="badge badge-grey">inactive</span>
          <?php endif; ?>
        </td>
        <td>
          <div class="actions">
            <a class="btn btn-small btn-secondary" href="funds.php?edit=<?= (int) $f['fund_id'] ?>">Edit</a>

            <form method="post" class="inline">
              <input type="hidden" name="action" value="active">
              <input type="hidden" name="fund_id" value="<?= (int) $f['fund_id'] ?>">
              <input type="hidden" name="is_active" value="<?= $f['is_active'] ? 0 : 1 ?>">
              <button type="submit" class="btn-small btn-secondary">
                <?= $f['is_active'] ? 'Deactivate' : 'Activate' ?>
              </button>
            </form>

            <form method="post" class="inline" data-confirm="Delete the fund <?= e($f['fund_name']) ?>?">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="fund_id" value="<?= (int) $f['fund_id'] ?>">
              <button type="submit" class="btn-small btn-danger">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
