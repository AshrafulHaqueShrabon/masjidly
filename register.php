<?php
require_once __DIR__ . '/includes/init.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) $errors[] = 'Enter an 11-digit mobile number.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        try {
            // role is left out, so the new account gets the default: member
            db_run("INSERT INTO users (full_name, email, phone, password_hash)
                    VALUES (?, ?, ?, ?)",
                   'ssss', [$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Account created. Please log in.');
            redirect(BASE_URL . '/login.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) {   // 1062 = duplicate value in a UNIQUE column
                throw $ex;
            }
            $errors[] = 'That email is already registered.';
        }
    }
}

$page_title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="card">
    <h1>Create an account</h1>
    <p class="muted">Members can see their own donations and receipts and pledge iftar.</p>
    <?php if ($errors): ?>
      <div class="flash error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post">
      <div class="field">
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label for="phone">Mobile number</label>
        <input id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="01XXXXXXXXX"
               inputmode="numeric" pattern="01[3-9][0-9]{8}" required>
        <div class="hint">11 digits, starting with 01</div>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="6" required>
        <div class="hint">At least 6 characters</div>
      </div>
      <button type="submit" class="btn-block">Create account</button>
    </form>
  </div>
  <p class="small muted below">
    Already registered? <a href="<?= BASE_URL ?>/login.php">Log in</a>
  </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
