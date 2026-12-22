<?php
// Feature 4: the expense categories. Only this page adds, renames or deletes them.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['action'] === 'add') {
            run("INSERT INTO expense_categories (category_name) VALUES (?)", [$_POST['category_name']]);
        }
        if ($_POST['action'] === 'rename') {
            run("UPDATE expense_categories SET category_name = ? WHERE category_id = ?",
                [$_POST['category_name'], $_POST['category_id']]);
        }
        if ($_POST['action'] === 'delete') {
            run("DELETE FROM expense_categories WHERE category_id = ?", [$_POST['category_id']]);
        }
    } catch (mysqli_sql_exception $ex) {
        go('categories.php', 'Not changed: the name already exists, or expenses still use this category.', 'error');
    }
    go('categories.php', 'Categories updated.');
}

$categories = run("SELECT c.category_id, c.category_name, COUNT(e.expense_id) AS used
                   FROM expense_categories c
                   LEFT JOIN expenses e ON e.category_id = c.category_id
                   GROUP BY c.category_id, c.category_name
                   ORDER BY c.category_name");

$title = 'Expense categories';
require '../includes/header.php';
?>
<h1>Expense categories</h1>
<form method="post" class="filter">
  <input type="hidden" name="action" value="add">
  <label>New category <input name="category_name" maxlength="50" required></label>
  <button type="submit">Add</button>
</form>

<table>
  <tr><th>Category</th><th class="number">Expenses</th><th></th></tr>
  <?php while ($c = mysqli_fetch_assoc($categories)): ?>
    <tr>
      <td>
        <form method="post" class="row-form">
          <input type="hidden" name="action" value="rename">
          <input type="hidden" name="category_id" value="<?= e($c['category_id']) ?>">
          <input name="category_name" maxlength="50" value="<?= e($c['category_name']) ?>" aria-label="Category name" required>
          <button type="submit">Rename</button>
        </form>
      </td>
      <td class="number"><?= e($c['used']) ?></td>
      <td>
        <form method="post" class="row-form" onsubmit="return confirm('Delete this category?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="category_id" value="<?= e($c['category_id']) ?>">
          <button type="submit" class="delete">Delete</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
