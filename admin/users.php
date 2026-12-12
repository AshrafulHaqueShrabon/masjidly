<?php
// admin/users.php - shared groundwork: list accounts and change a user's role.
// Every feature page follows the same three steps.
require_once __DIR__ . '/../includes/init.php';
require_admin();

// Step 1: handle the submitted form (POST), then redirect.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int) ($_POST['user_id'] ?? 0);
    $role    = $_POST['role'] ?? '';

    if ($user_id === (int) current_user()['user_id']) {
        flash('error', 'You cannot change your own role.');
    } elseif (!in_array($role, ['admin', 'member'], true)) {
        flash('error', 'Unknown role.');
    } else {
        // Staff are managed on the staff page, so their role is not changed here
        db_run("UPDATE users SET role = ? WHERE user_id = ? AND role <> 'staff'",
               'si', [$role, $user_id]);
        flash('success', 'Role updated.');
    }
    redirect('users.php');   // reloading the page will not resubmit the form
}

// Step 2: read the data the page shows.
$users = db_all("SELECT u.user_id, u.full_name, u.email, u.phone, u.role,
                        DATE_FORMAT(u.created_at, '%d %b %Y') AS joined
                 FROM users u
                 ORDER BY u.role, u.full_name");

// Step 3: show the page.
$page_title = 'Users';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Users</h1>
    <p class="lead">Everyone who can log in. Staff accounts are managed on the Staff page.</p>
  </div>
  <input type="search" data-filter="#users-table" placeholder="Filter by name or email" class="filter-box">
</div>
<div class="table-wrap">
<table id="users-table">
  <thead>
    <tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Role</th></tr>
  </thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= e($u['full_name']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td class="nowrap"><?= e($u['phone']) ?></td>
      <td class="nowrap"><?= e($u['joined']) ?></td>
      <td>
        <?php if ($u['role'] === 'staff'): ?>
          <span class="badge badge-amber">staff</span>
        <?php else: ?>
          <form method="post" class="inline">
            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
            <select name="role" aria-label="Role of <?= e($u['full_name']) ?>">
              <option value="member" <?= $u['role'] === 'member' ? 'selected' : '' ?>>member</option>
              <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
            </select>
            <button type="submit" class="btn-small">Save</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
