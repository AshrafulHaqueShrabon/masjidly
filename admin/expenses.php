<?php
// Feature 4: list, filter, add, edit and delete expenses.
// Rule: an expense can never be larger than the money left in its fund.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'delete') {
        run("DELETE FROM expenses WHERE expense_id = ?", [$_POST['expense_id']]);
        go('expenses.php', 'Expense deleted. Its money is back in the fund.');
    }

    // action = save: expense_id 0 means a new expense
    $id      = $_POST['expense_id'];
    $back    = $id == 0 ? 'expenses.php' : "expenses.php?edit=$id";
    $voucher = $_POST['voucher_no'] === '' ? null : $_POST['voucher_no'];   // empty -> NULL

    // How much can this fund pay? When editing, the old amount is given back first.
    $left = run_one("SELECT balance FROM fund_balances WHERE fund_id = ?", [$_POST['fund_id']])['balance'] ?? 0;
    $old  = run_one("SELECT amount FROM expenses WHERE expense_id = ? AND fund_id = ?", [$id, $_POST['fund_id']]);
    $left = $left + ($old['amount'] ?? 0);

    if ($_POST['amount'] <= 0 || $_POST['expense_date'] === '' || $_POST['expense_date'] > date('Y-m-d')) {
        go($back, 'Enter an amount above zero and a date that is not in the future.', 'error');
    }
    if ($_POST['amount'] > $left) {
        go($back, 'Not enough money in this fund. It has ' . money($left) . '.', 'error');
    }
    try {
        if ($id == 0) {
            run("INSERT INTO expenses (fund_id, category_id, amount, expense_date, voucher_no, description, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$_POST['fund_id'], $_POST['category_id'], $_POST['amount'], $_POST['expense_date'],
                 $voucher, $_POST['description'], $_SESSION['user_id']]);
        } else {
            run("UPDATE expenses SET fund_id = ?, category_id = ?, amount = ?, expense_date = ?,
                                     voucher_no = ?, description = ?
                 WHERE expense_id = ?",
                [$_POST['fund_id'], $_POST['category_id'], $_POST['amount'], $_POST['expense_date'],
                 $voucher, $_POST['description'], $id]);
        }
    } catch (mysqli_sql_exception $ex) {   // voucher_no is UNIQUE
        go($back, 'Not saved: that voucher number is already used.', 'error');
    }
    go('expenses.php', 'Expense saved.');
}

// Filters from the address. 0 = all.
$from        = $_GET['from'] ?? date('Y-01-01');   // the start of this year
$to          = $_GET['to'] ?? date('Y-m-d');
$fund_id     = $_GET['fund_id'] ?? 0;
$category_id = $_GET['category_id'] ?? 0;

$expenses = run("SELECT e.expense_id, e.expense_date, e.voucher_no, f.fund_name, c.category_name, e.amount, e.description
                 FROM expenses e
                 JOIN funds f              ON f.fund_id = e.fund_id
                 JOIN expense_categories c ON c.category_id = e.category_id
                 WHERE e.expense_date BETWEEN ? AND ?
                   AND (? = 0 OR e.fund_id = ?)
                   AND (? = 0 OR e.category_id = ?)
                 ORDER BY e.expense_date DESC, e.expense_id DESC",
                [$from, $to, $fund_id, $fund_id, $category_id, $category_id]);

$funds      = run("SELECT fund_id, fund_name, balance FROM fund_balances ORDER BY fund_name");
$categories = run("SELECT category_id, category_name FROM expense_categories ORDER BY category_name");

// expenses.php?edit=12 puts expense 12 into the form
$edit = isset($_GET['edit']) ? run_one("SELECT * FROM expenses WHERE expense_id = ?", [$_GET['edit']]) : null;

$title = 'Expenses';
require '../includes/header.php';
?>
<h1>Expenses</h1>

<form method="get" class="filter">
  <label>From <input type="date" name="from" value="<?= e($from) ?>" required></label>
  <label>To <input type="date" name="to" value="<?= e($to) ?>" required></label>
  <label>Fund
    <select name="fund_id">
      <option value="0">All funds</option>
      <?php foreach ($funds as $f): // foreach, because this list is used again in the form below ?>
        <option value="<?= e($f['fund_id']) ?>" <?= $f['fund_id'] == $fund_id ? 'selected' : '' ?>><?= e($f['fund_name']) ?></option>
      <?php endforeach; ?>
    </select></label>
  <label>Category
    <select name="category_id">
      <option value="0">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= e($c['category_id']) ?>" <?= $c['category_id'] == $category_id ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select></label>
  <button type="submit">Show</button>
</form>

<div class="card" id="form">
  <h2><?= $edit ? 'Edit expense' : 'Add an expense' ?></h2>
  <form method="post" action="expenses.php">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="expense_id" value="<?= e($edit['expense_id'] ?? 0) ?>">
    <label>Paid from fund
      <select name="fund_id" required>
        <?php foreach ($funds as $f): ?>
          <option value="<?= e($f['fund_id']) ?>" <?= $f['fund_id'] == ($edit['fund_id'] ?? 0) ? 'selected' : '' ?>><?= e($f['fund_name']) ?> (<?= money($f['balance']) ?> left)</option>
        <?php endforeach; ?>
      </select></label>
    <label>Category
      <select name="category_id" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['category_id']) ?>" <?= $c['category_id'] == ($edit['category_id'] ?? 0) ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label>Amount (Tk) <input type="number" name="amount" min="1" step="0.01" value="<?= e($edit['amount'] ?? '') ?>" required></label>
    <label>Date <input type="date" name="expense_date" max="<?= date('Y-m-d') ?>" value="<?= e($edit['expense_date'] ?? date('Y-m-d')) ?>" required></label>
    <label>Voucher no. (optional) <input name="voucher_no" maxlength="30" value="<?= e($edit['voucher_no'] ?? '') ?>"></label>
    <label>Description <input name="description" maxlength="255" value="<?= e($edit['description'] ?? '') ?>"></label>
    <div class="actions">
      <button type="submit"><?= $edit ? 'Save changes' : 'Save expense' ?></button>
      <?php if ($edit): ?><a href="expenses.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<table>
  <tr><th>Date</th><th>Voucher</th><th>Fund</th><th>Category</th><th>Description</th><th class="number">Amount</th><th></th></tr>
  <?php $total = 0; ?>
  <?php while ($x = mysqli_fetch_assoc($expenses)): $total += $x['amount']; ?>
    <tr>
      <td class="nowrap"><?= e($x['expense_date']) ?></td>
      <td class="nowrap"><?= e($x['voucher_no']) ?></td>
      <td><?= e($x['fund_name']) ?></td>
      <td><?= e($x['category_name']) ?></td>
      <td><?= e($x['description']) ?></td>
      <td class="number"><?= money($x['amount']) ?></td>
      <td>
        <a href="expenses.php?edit=<?= e($x['expense_id']) ?>#form">Edit</a>
        <form method="post" class="row-form" onsubmit="return confirm('Delete this expense?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="expense_id" value="<?= e($x['expense_id']) ?>">
          <button type="submit" class="delete">Delete</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
  <tr class="total"><td colspan="5"><?= mysqli_num_rows($expenses) ?> expenses</td><td class="number"><?= money($total) ?></td><td></td></tr>
</table>
<?php require '../includes/footer.php'; ?>
