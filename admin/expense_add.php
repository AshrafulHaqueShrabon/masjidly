<?php
// admin/expense_add.php - Feature 4 (Member 2): record a new expense, or edit one
// (expense_add.php?edit=12). An expense can never be larger than the money in its fund.
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/finance.php';
require_admin();

// Job 1: save the expense, then go to the list
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expense_id  = (int) ($_POST['expense_id'] ?? 0);          // 0 = a new expense
    $fund_id     = (int) ($_POST['fund_id'] ?? 0);
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $amount      = (float) ($_POST['amount'] ?? 0);
    $date        = $_POST['expense_date'] ?? '';
    $voucher     = trim($_POST['voucher_no'] ?? '') ?: null;   // empty -> NULL
    $description = trim($_POST['description'] ?? '') ?: null;
    $back        = $expense_id ? "expense_add.php?edit=$expense_id" : 'expense_add.php';

    // Money available: the fund's balance. When an expense is edited and stays in the
    // same fund, its old amount is already counted as spent, so it is added back first.
    $available = fund_balance($fund_id);
    $old = null;
    if ($expense_id) {
        $old = db_one("SELECT fund_id, amount FROM expenses WHERE expense_id = ?", 'i', [$expense_id]);
        if ($old && (int) $old['fund_id'] === $fund_id) {
            $available += (float) $old['amount'];
        }
    }
    $fund     = db_one("SELECT fund_id FROM funds WHERE fund_id = ?", 'i', [$fund_id]);
    $category = db_one("SELECT category_id FROM expense_categories WHERE category_id = ?", 'i', [$category_id]);

    if ($expense_id && !$old) {
        flash('error', 'That expense was not found.');
        redirect('expenses.php');
    } elseif (!$fund || !$category) {
        flash('error', 'Choose a fund and a category.');
    } elseif ($amount <= 0 || !is_date($date) || $date > date('Y-m-d')) {
        flash('error', 'Enter an amount above zero and a date that is not in the future.');
    } elseif ($amount > $available) {
        flash('error', 'Not enough money in this fund. ' . ($expense_id ? 'Available' : 'Balance')
                     . ': ' . money($available));
    } else {
        try {
            if ($expense_id) {
                db_run("UPDATE expenses
                        SET fund_id = ?, category_id = ?, amount = ?, expense_date = ?,
                            voucher_no = ?, description = ?
                        WHERE expense_id = ?",
                       'iidsssi', [$fund_id, $category_id, $amount, $date,
                                   $voucher, $description, $expense_id]);
                flash('success', 'Expense updated.');
            } else {
                db_run("INSERT INTO expenses (fund_id, category_id, amount, expense_date,
                                              voucher_no, description, recorded_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)",
                       'iidsssi', [$fund_id, $category_id, $amount, $date,
                                   $voucher, $description, current_user()['user_id']]);
                flash('success', 'Expense saved.');
            }
            redirect('expenses.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {   // voucher_no is UNIQUE
                throw $ex;
            }
            flash('error', 'That voucher number is already used.');
        }
    }
    redirect($back);
}

// Job 2: read the data.
// expense_add.php?edit=12 loads expense 12 into the form
$editing = null;
if (isset($_GET['edit'])) {
    $editing = db_one("SELECT expense_id, fund_id, category_id, amount, expense_date,
                              voucher_no, description
                       FROM expenses
                       WHERE expense_id = ?", 'i', [(int) $_GET['edit']]);
    if (!$editing) {
        flash('error', 'That expense was not found.');
        redirect('expenses.php');
    }
}

// Every fund with the money left in it (from the fund_balances view)
$funds = db_all("SELECT fund_id, fund_name, is_active, balance
                 FROM fund_balances
                 ORDER BY is_active DESC, fund_name");
$categories = db_all("SELECT category_id, category_name
                      FROM expense_categories
                      ORDER BY category_name");

// Job 3: show the page.
$page_title = $editing ? 'Edit expense' : 'Add an expense';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $editing ? 'Edit expense' : 'Add an expense' ?></h1>
    <p class="lead">The fund must have enough money left: each fund shows its balance.</p>
  </div>
  <div class="actions">
    <a class="btn btn-secondary" href="expenses.php">All expenses</a>
  </div>
</div>

<form method="post" class="card form-narrow">
  <input type="hidden" name="expense_id" value="<?= (int) ($editing['expense_id'] ?? 0) ?>">

  <div class="field">
    <label for="fund_id">Paid from fund</label>
    <select id="fund_id" name="fund_id" required>
      <option value="">Choose a fund</option>
      <?php foreach ($funds as $f): ?>
        <option value="<?= (int) $f['fund_id'] ?>"
          <?= (int) ($editing['fund_id'] ?? 0) === (int) $f['fund_id'] ? 'selected' : '' ?>>
          <?= e($f['fund_name']) ?> (<?= money($f['balance']) ?> left<?= $f['is_active'] ? '' : ', inactive' ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="form-row">
    <div class="field">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" required>
        <option value="">Choose a category</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['category_id'] ?>"
            <?= (int) ($editing['category_id'] ?? 0) === (int) $c['category_id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="hint"><a href="categories.php">Add a category</a></div>
    </div>
    <div class="field">
      <label for="amount">Amount (Tk)</label>
      <input type="number" id="amount" name="amount" min="0.01" max="99999999" step="0.01" required
             value="<?= e($editing['amount'] ?? '') ?>">
    </div>
  </div>

  <div class="form-row">
    <div class="field">
      <label for="expense_date">Date</label>
      <input type="date" id="expense_date" name="expense_date" max="<?= date('Y-m-d') ?>" required
             value="<?= e($editing['expense_date'] ?? date('Y-m-d')) ?>">
    </div>
    <div class="field">
      <label for="voucher_no">Voucher no.</label>
      <input id="voucher_no" name="voucher_no" maxlength="30" placeholder="Optional"
             value="<?= e($editing['voucher_no'] ?? '') ?>">
    </div>
  </div>

  <div class="field">
    <label for="description">Description</label>
    <input id="description" name="description" maxlength="255" placeholder="What was it for?"
           value="<?= e($editing['description'] ?? '') ?>">
  </div>

  <div class="form-actions">
    <button type="submit"><?= $editing ? 'Save changes' : 'Save expense' ?></button>
    <a class="btn btn-secondary" href="expenses.php">Cancel</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
