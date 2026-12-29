<?php
require 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = mysqli_prepare($conn, "SELECT user_id, full_name, password_hash, role, is_active FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $_POST['email']);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($_POST['password'], $user['password_hash'])) {   // compares with the stored hash
        if ($user['role'] === 'staff' && !$user['is_active']) {   // staff who left cannot log in
            $error = 'This staff account is no longer active.';
        } else {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name']    = $user['full_name'];
            $_SESSION['role']    = $user['role'];
            header('Location: ' . ($user['role'] === 'admin' ? '/masjidly/admin/dashboard.php' : '/masjidly/index.php'));
            exit;
        }
    } else {
        $error = 'Wrong email or password.';
    }
}

$title = 'Log in';
require 'includes/header.php';
?>
<div class="login-box card">
  <h1>Log in</h1>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Email</label>
    <input type="email" name="email" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <button type="submit">Log in</button>
  </form>
  <p>No account? <a href="register.php">Register</a></p>
</div>
<?php require 'includes/footer.php'; ?>
