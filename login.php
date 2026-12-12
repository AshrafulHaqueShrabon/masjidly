<?php
require_once __DIR__ . '/includes/init.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = db_one("SELECT user_id, full_name, password_hash, role, is_active
                    FROM users
                    WHERE email = ?",
                   's', [trim($_POST['email'] ?? '')]);

    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        if ($user['role'] === 'staff' && !$user['is_active']) {
            $error = 'This staff account is no longer active. Please contact the committee.';
        } else {
            session_regenerate_id(true);      // new session id after login
            unset($user['password_hash'], $user['is_active']);   // keep only what pages need
            $_SESSION['user'] = $user;        // user_id, full_name, role
            redirect(BASE_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/index.php'));
        }
    } else {
        $error = 'Wrong email or password.';
    }
}

$page_title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card">
    <h1>Log in</h1>
    <p class="muted">Committee admins, members and staff all log in here.</p>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button type="submit" class="btn-block">Log in</button>
    </form>
  </div>
  <p class="small muted below">
    No account yet? <a href="<?= BASE_URL ?>/register.php">Register</a>
  </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
