<?php
// Feature 1: add, edit, activate / deactivate and delete funds.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'];
    $fund_id = $_POST['fund_id'] ?? 0;

    if ($action === 'save') {
        $target = $_POST['target_amount'] === '' ? null : $_POST['target_amount'];   // empty -> NULL
        try {
            if ($fund_id == 0) {
                run("INSERT INTO funds (fund_name, description, target_amount) VALUES (?, ?, ?)",
                    [$_POST['fund_name'], $_POST['description'], $target]);
            } else {
                run("UPDATE funds SET fund_name = ?, description = ?, target_amount = ? WHERE fund_id = ?",
                    [$_POST['fund_name'], $_POST['description'], $target, $fund_id]);
            }
        } catch (mysqli_sql_exception $ex) {
            go('funds.php', 'Not saved: that name is already used, or the target is not above zero.', 'error');
        }
        go('funds.php', 'Fund saved.');
    }

    if ($action === 'switch') {   // active -> inactive, inactive -> active
        run("UPDATE funds SET is_active = 1 - is_active WHERE fund_id = ?", [$fund_id]);
        go('funds.php', 'Fund status changed.');
    }

    if ($action === 'delete') {
        try {
            run("DELETE FROM funds WHERE fund_id = ?", [$fund_id]);
        } catch (mysqli_sql_exception $ex) {   // a foreign key still points to this fund
            go('funds.php', 'This fund has transactions, so it cannot be deleted. Deactivate it instead.', 'error');
        }
        go('funds.php', 'Fund deleted.');
    }
}

$funds = run("SELECT f.fund_id, f.fund_name, f.target_amount, f.is_active,
                     b.total_in, b.total_out, b.balance
              FROM funds f
              JOIN fund_balances b ON b.fund_id = f.fund_id
              ORDER BY f.fund_name");

// funds.php?edit=3 puts fund 3 into the form
$edit = isset($_GET['edit']) ? run_one("SELECT * FROM funds WHERE fund_id = ?", [$_GET['edit']]) : null;

$title = 'Funds';
require '../includes/header.php';
?>
<h1>Funds</h1>
<table>
  <tr>
    <th>Fund</th><th class="number">Target</th><th class="number">Money in</th><th class="number">Money out</th>
    <th class="number">Balance</th><th>Status</th><th></th>
  </tr>
  <?php while ($f = mysqli_fetch_assoc($funds)): ?>
    <tr>
      <td><?= e($f['fund_name']) ?></td>
      <td class="number"><?= $f['target_amount'] === null ? '-' : money($f['target_amount']) ?></td>
      <td class="number"><?= money($f['total_in']) ?></td>
      <td class="number"><?= money($f['total_out']) ?></td>
      <td class="number"><strong><?= money($f['balance']) ?></strong></td>
      <td><span class="badge <?= $f['is_active'] ? 'active' : '' ?>"><?= $f['is_active'] ? 'Active' : 'Inactive' ?></span></td>
      <td>
        <a href="funds.php?edit=<?= e($f['fund_id']) ?>#form">Edit</a>
        <form method="post" class="row-form">
          <input type="hidden" name="action" value="switch">
          <input type="hidden" name="fund_id" value="<?= e($f['fund_id']) ?>">
          <button type="submit"><?= $f['is_active'] ? 'Deactivate' : 'Activate' ?></button>
        </form>
        <form method="post" class="row-form" onsubmit="return confirm('Delete this fund?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="fund_id" value="<?= e($f['fund_id']) ?>">
          <button type="submit" class="delete">Delete</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>

<div class="card" id="form">
  <h2><?= $edit ? 'Edit fund' : 'New fund' ?></h2>
  <form method="post" action="funds.php">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="fund_id" value="<?= e($edit['fund_id'] ?? 0) ?>">
    <label>Name <input name="fund_name" maxlength="50" value="<?= e($edit['fund_name'] ?? '') ?>" required></label>
    <label>Description <input name="description" maxlength="255" value="<?= e($edit['description'] ?? '') ?>"></label>
    <label>Target (Tk), optional
      <input type="number" name="target_amount" min="1" step="0.01" value="<?= e($edit['target_amount'] ?? '') ?>"></label>
    <div class="actions">
      <button type="submit"><?= $edit ? 'Save changes' : 'Create fund' ?></button>
      <?php if ($edit): ?><a href="funds.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<?php require '../includes/footer.php'; ?>
