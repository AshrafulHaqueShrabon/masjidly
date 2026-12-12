<?php
// admin/expenses.php - Feature 4 (Member 2): every expense, filtered by date, fund and category.
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Job 1: delete an expense that was entered by mistake
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $stmt = db_run("DELETE FROM expenses WHERE expense_id = ?", 'i', [(int) ($_POST['expense_id'] ?? 0)]);
    flash($stmt->affected_rows ? 'success' : 'error',
          $stmt->affected_rows ? 'Expense deleted. Its money is back in the fund.' : 'That expense was not found.');
    redirect('expenses.php');
}

// The filters come from the address. 0 means "all" for the fund and the category.
$from        = $_GET['from'] ?? '';
$to          = $_GET['to'] ?? '';
$fund_id     = (int) ($_GET['fund_id'] ?? 0);
$category_id = (int) ($_GET['category_id'] ?? 0);
if (!is_date($from)) {
    $from = date('Y-m-01', strtotime('-2 months'));    // the last three months
}
if (!is_date($to)) {
    $to = date('Y-m-d');
}

// Job 2: read the data.
$expenses = db_all("SELECT e.expense_id, e.expense_date, e.voucher_no,
                           f.fund_name, c.category_name, e.amount, e.description
                    FROM expenses e
                    JOIN funds f              ON f.fund_id     = e.fund_id
                    JOIN expense_categories c ON c.category_id = e.category_id
                    WHERE e.expense_date BETWEEN ? AND ?
                      AND (? = 0 OR e.fund_id = ?)
                      AND (? = 0 OR e.category_id = ?)
                    ORDER BY e.expense_date DESC",
                   'ssiiii', [$from, $to, $fund_id, $fund_id, $category_id, $category_id]);

$total      = array_sum(array_column($expenses, 'amount'));
$funds      = db_all("SELECT fund_id, fund_name FROM funds ORDER BY fund_name");
$categories = db_all("SELECT category_id, category_name FROM expense_categories ORDER BY category_name");

// Job 3: show the page.
$page_title = 'Expenses';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Expenses</h1>
    <p class="lead">Every taka spent, except salaries.</p>
  </div>
  <div class="actions">
    <a class="btn" href="expense_add.php">Add an expense</a>
    <a class="btn btn-secondary" href="categories.php">Categories</a>
  </div>
</div>

<form method="get" class="filters">
  <div class="field">
    <label for="from">From</label>
    <input type="date" id="from" name="from" value="<?= e($from) ?>">
  </div>
  <div class="field">
    <label for="to">To</label>
    <input type="date" id="to" name="to" value="<?= e($to) ?>">
  </div>
  <div class="field">
    <label for="fund_id">Fund</label>
    <select id="fund_id" name="fund_id">
      <option value="0">All funds</option>
      <?php foreach ($funds as $f): ?>
        <option value="<?= (int) $f['fund_id'] ?>" <?= $fund_id === (int) $f['fund_id'] ? 'selected' : '' ?>>
          <?= e($f['fund_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label for="category_id">Category</label>
    <select id="category_id" name="category_id">
      <option value="0">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['category_id'] ?>" <?= $category_id === (int) $c['category_id'] ? 'selected' : '' ?>>
          <?= e($c['category_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit">Show</button>
</form>

<?php if (!$expenses): ?>
  <div class="empty">No expenses match these filters.</div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Date</th><th>Voucher</th><th>Fund</th><th>Category</th><th>Description</th>
          <th class="num">Amount</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($expenses as $x): ?>
        <tr>
          <td class="nowrap"><?= e(nice_date($x['expense_date'])) ?></td>
          <td class="nowrap"><?= e($x['voucher_no'] ?? '') ?></td>
          <td><?= e($x['fund_name']) ?></td>
          <td><?= e($x['category_name']) ?></td>
          <td><?= e($x['description'] ?? '') ?></td>
          <td class="num"><?= money($x['amount']) ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-small btn-secondary" href="expense_add.php?edit=<?= (int) $x['expense_id'] ?>">Edit</a>
              <form method="post" class="inline" data-confirm="Delete this expense of <?= e(money($x['amount'])) ?>?">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="expense_id" value="<?= (int) $x['expense_id'] ?>">
                <button type="submit" class="btn-small btn-danger">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="5"><?= count($expenses) ?> expenses</td>
          <td class="num"><?= money($total) ?></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
