<?php
// Admin: everyone who can log in, and change a member to admin (or back).
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['user_id'] == $_SESSION['user_id']) {
        go('users.php', 'You cannot change your own role.', 'error');
    }
    if (!in_array($_POST['role'], ['admin', 'member'])) {
        go('users.php', 'Choose admin or member.', 'error');
    }
    run("UPDATE users SET role = ? WHERE user_id = ? AND role <> 'staff'", [$_POST['role'], $_POST['user_id']]);
    go('users.php', 'Role changed.');
}

$users = run("SELECT user_id, full_name, email, phone, role FROM users ORDER BY role, full_name");

$title = 'Users';
require '../includes/header.php';
?>
<h1>Users</h1>
<table>
  <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th></th></tr>
  <?php while ($u = mysqli_fetch_assoc($users)): ?>
    <tr>
      <td><?= e($u['full_name']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= e($u['phone']) ?></td>
      <td><?= e(label($u['role'])) ?></td>
      <td>
        <?php if ($u['role'] !== 'staff' && $u['user_id'] != $_SESSION['user_id']): ?>
          <?php $new_role = $u['role'] === 'admin' ? 'member' : 'admin'; ?>
          <form method="post" class="row-form">
            <input type="hidden" name="user_id" value="<?= e($u['user_id']) ?>">
            <input type="hidden" name="role" value="<?= $new_role ?>">
            <button type="submit">Make <?= $new_role ?></button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
<p>Staff accounts are managed on the <a href="staff.php">Staff</a> page.</p>
<?php require '../includes/footer.php'; ?>
