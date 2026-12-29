<?php
require 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);   // only the hash is saved, never the password
    $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'ssss', $_POST['full_name'], $_POST['email'], $_POST['phone'], $hash);
    try {
        mysqli_stmt_execute($stmt);
        go('/masjidly/login.php', 'Account created. Please log in.');
    } catch (mysqli_sql_exception $ex) {
        $error = 'That email is already registered.';   // email is UNIQUE
    }
}

$title = 'Register';
require 'includes/header.php';
?>
<div class="login-box card">
  <h1>Create an account</h1>
  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Full name</label>
    <input name="full_name" required>
    <label>Email</label>
    <input type="email" name="email" required>
    <label>Mobile number</label>
    <input name="phone" pattern="01[3-9][0-9]{8}" placeholder="01XXXXXXXXX" required>
    <label>Password</label>
    <input type="password" name="password" minlength="6" required>
    <button type="submit">Create account</button>
  </form>
  <p>Already registered? <a href="login.php">Log in</a></p>
</div>
<?php require 'includes/footer.php'; ?>
