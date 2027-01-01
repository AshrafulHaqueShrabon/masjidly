<?php
// Feature 5: the paid staff. A staff member is a row in users with role = 'staff'
// (Staff is a subclass of User in the EER diagram). People who leave are deactivated, never deleted.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['staff_id'];

    if ($_POST['action'] === 'switch') {   // active -> left, left -> active
        run("UPDATE users SET is_active = 1 - is_active WHERE user_id = ? AND role = 'staff'", [$id]);
        go('staff.php', 'Staff status changed.');
    }

    // action = save: staff_id 0 means a new person
    if ($_POST['monthly_salary'] <= 0) {
        go('staff.php', 'The salary must be above zero.', 'error');
    }
    if ($id == 0) {
        try {
            run("INSERT INTO users (full_name, email, phone, password_hash, role,
                                    designation, monthly_salary, joining_date, is_active)
                 VALUES (?, ?, ?, ?, 'staff', ?, ?, ?, 1)",
                [$_POST['full_name'], $_POST['email'], $_POST['phone'], password_hash($_POST['password'], PASSWORD_DEFAULT),
                 $_POST['designation'], $_POST['monthly_salary'], $_POST['joining_date']]);
        } catch (mysqli_sql_exception $ex) {   // email is UNIQUE
            go('staff.php', 'Not saved: that email is already used.', 'error');
        }
    } else {
        run("UPDATE users SET full_name = ?, phone = ?, designation = ?, monthly_salary = ?
             WHERE user_id = ? AND role = 'staff'",
            [$_POST['full_name'], $_POST['phone'], $_POST['designation'], $_POST['monthly_salary'], $id]);
    }
    go('staff.php', 'Staff member saved.');
}

// LEFT JOIN keeps the staff who were never paid
$staff = run("SELECT u.user_id, u.full_name, u.designation, u.monthly_salary, u.is_active,
                     COUNT(p.salary_month) AS months_paid,
                     COALESCE(SUM(p.amount), 0) AS total_paid,
                     DATE_FORMAT(MAX(p.salary_month), '%b %Y') AS last_paid
              FROM users u
              LEFT JOIN salary_payments p ON p.staff_id = u.user_id
              WHERE u.role = 'staff'
              GROUP BY u.user_id, u.full_name, u.designation, u.monthly_salary, u.is_active
              ORDER BY u.is_active DESC, u.full_name");

// staff.php?edit=17 puts that person into the form
$edit = isset($_GET['edit'])
      ? run_one("SELECT * FROM users WHERE user_id = ? AND role = 'staff'", [$_GET['edit']])
      : null;

$title = 'Staff';
require '../includes/header.php';
?>
<h1>Staff</h1>
<table>
  <tr>
    <th>Name</th><th>Designation</th><th class="number">Monthly salary</th><th class="number">Months paid</th>
    <th class="number">Total paid</th><th>Last paid</th><th>Status</th><th></th>
  </tr>
  <?php while ($s = mysqli_fetch_assoc($staff)): ?>
    <tr>
      <td><a href="salary_history.php?staff_id=<?= e($s['user_id']) ?>"><?= e($s['full_name']) ?></a></td>
      <td><?= e(label($s['designation'])) ?></td>
      <td class="number"><?= money($s['monthly_salary']) ?></td>
      <td class="number"><?= e($s['months_paid']) ?></td>
      <td class="number"><?= money($s['total_paid']) ?></td>
      <td><?= e($s['last_paid'] ?? 'Never') ?></td>
      <td><span class="badge <?= $s['is_active'] ? 'active' : '' ?>"><?= $s['is_active'] ? 'Active' : 'Left' ?></span></td>
      <td>
        <a href="staff.php?edit=<?= e($s['user_id']) ?>#form">Edit</a>
        <form method="post" class="row-form">
          <input type="hidden" name="action" value="switch">
          <input type="hidden" name="staff_id" value="<?= e($s['user_id']) ?>">
          <button type="submit"><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>

<div class="card" id="form">
  <h2><?= $edit ? 'Edit staff member' : 'Add a staff member' ?></h2>
  <form method="post" action="staff.php">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="staff_id" value="<?= e($edit['user_id'] ?? 0) ?>">
    <label>Full name <input name="full_name" maxlength="100" value="<?= e($edit['full_name'] ?? '') ?>" required></label>
    <label>Mobile number
      <input name="phone" pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" value="<?= e($edit['phone'] ?? '') ?>" required></label>
    <label>Designation
      <select name="designation">
        <?php foreach (['imam', 'muazzin', 'khadem', 'other'] as $d): ?>
          <option value="<?= $d ?>" <?= $d === ($edit['designation'] ?? '') ? 'selected' : '' ?>><?= label($d) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label>Monthly salary (Tk)
      <input type="number" name="monthly_salary" min="1" step="0.01" value="<?= e($edit['monthly_salary'] ?? '') ?>" required></label>
    <?php if (!$edit): ?>
      <label>Email (for logging in) <input type="email" name="email" maxlength="100" required></label>
      <label>First password <input type="password" name="password" minlength="6" required></label>
      <label>Joining date <input type="date" name="joining_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
    <?php endif; ?>
    <div class="actions">
      <button type="submit"><?= $edit ? 'Save changes' : 'Add staff member' ?></button>
      <?php if ($edit): ?><a href="staff.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<?php require '../includes/footer.php'; ?>
