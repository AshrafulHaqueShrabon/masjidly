<?php
// admin/categories.php - Feature 4 (Member 2): expense categories.
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Job 1: a button was pressed -> change the data, then reload the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $category_id = (int) ($_POST['category_id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        $name = trim($_POST['category_name'] ?? '');
        if ($name === '') {
            flash('error', 'Type a name for the category.');
        } else {
            try {
                if ($action === 'add') {
                    db_run("INSERT INTO expense_categories (category_name) VALUES (?)", 's', [$name]);
                    flash('success', "Category \"$name\" added.");
                } else {
                    db_run("UPDATE expense_categories SET category_name = ? WHERE category_id = ?",
                           'si', [$name, $category_id]);
                    flash('success', "Category renamed to \"$name\".");
                }
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() !== 1062) {   // 1062 = this name is already taken
                    throw $ex;
                }
                flash('error', "There is already a category called \"$name\".");
            }
        }
    }

    if ($action === 'delete') {
        try {
            db_run("DELETE FROM expense_categories WHERE category_id = ?", 'i', [$category_id]);
            flash('success', 'Category deleted.');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1451) {   // 1451 = expenses still point to it
                throw $ex;
            }
            flash('error', 'Expenses use this category, so it cannot be deleted.');
        }
    }

    redirect('categories.php');
}

// Job 2: read the data.
$categories = db_all("SELECT c.category_id, c.category_name,
                             COUNT(e.expense_id) AS times_used
                      FROM expense_categories c
                      LEFT JOIN expenses e ON e.category_id = c.category_id
                      GROUP BY c.category_id, c.category_name
                      ORDER BY c.category_name");

// categories.php?edit=3 loads category 3 into the form
$editing = null;
if (isset($_GET['edit'])) {
    $editing = db_one("SELECT category_id, category_name FROM expense_categories
                       WHERE category_id = ?", 'i', [(int) $_GET['edit']]);
}

// Job 3: show the page.
$page_title = 'Expense categories';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Expense categories</h1>
    <p class="lead">Electricity, water, repairs and the rest. A category that expenses use cannot be deleted.</p>
  </div>
  <div class="actions">
    <a class="btn btn-secondary" href="expenses.php">Expenses</a>
  </div>
</div>

<form method="post" class="card form-narrow">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <input type="hidden" name="category_id" value="<?= (int) ($editing['category_id'] ?? 0) ?>">
  <div class="field">
    <label for="category_name"><?= $editing ? 'Rename ' . e($editing['category_name']) : 'New category' ?></label>
    <input id="category_name" name="category_name" maxlength="50" required
           value="<?= e($editing['category_name'] ?? '') ?>">
  </div>
  <div class="form-actions">
    <button type="submit"><?= $editing ? 'Save name' : 'Add category' ?></button>
    <?php if ($editing): ?>
      <a class="btn btn-secondary" href="categories.php">Cancel</a>
    <?php endif; ?>
  </div>
</form>

<h2>All categories</h2>
<?php if (!$categories): ?>
  <div class="empty">No categories yet. Add the first one above.</div>
<?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Category</th><th class="num">Expenses</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
        <tr>
          <td><?= e($c['category_name']) ?></td>
          <td class="num"><?= (int) $c['times_used'] ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-small btn-secondary" href="categories.php?edit=<?= (int) $c['category_id'] ?>">Rename</a>
              <form method="post" class="inline" data-confirm="Delete the category <?= e($c['category_name']) ?>?">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="category_id" value="<?= (int) $c['category_id'] ?>">
                <button type="submit" class="btn-small btn-danger">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
