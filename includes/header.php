<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Masjidly') ?> | Masjidly</title>
  <link rel="stylesheet" href="/masjidly/style.css">
</head>
<body>
<header>
  <a class="brand" href="/masjidly/index.php">Masjidly</a>
  <nav>
    <a href="/masjidly/index.php">Home</a>
    <a href="/masjidly/fund_progress.php">Fund progress</a>
    <a href="/masjidly/iftar_calendar.php">Iftar calendar</a>
    <a href="/masjidly/report.php">Report</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="/masjidly/member/my_donations.php">My donations</a>
      <a href="/masjidly/logout.php">Log out (<?= e($_SESSION['name']) ?>)</a>
    <?php else: ?>
      <a href="/masjidly/login.php">Log in</a>
      <a href="/masjidly/register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>

<?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
  <nav class="admin-menu">
    <a href="/masjidly/admin/dashboard.php">Dashboard</a>
    <a href="/masjidly/admin/users.php">Users</a>
    <a href="/masjidly/admin/funds.php">Funds</a>
    <a href="/masjidly/admin/donations.php">Donations</a>
    <a href="/masjidly/admin/donor_history.php">Donors</a>
    <a href="/masjidly/admin/expenses.php">Expenses</a>
    <a href="/masjidly/admin/categories.php">Categories</a>
    <a href="/masjidly/admin/staff.php">Staff</a>
    <a href="/masjidly/admin/salaries.php">Salaries</a>
    <a href="/masjidly/admin/jamaat.php">Jamaat times</a>
    <a href="/masjidly/admin/programs.php">Programs</a>
    <a href="/masjidly/admin/ramadan.php">Ramadan</a>
    <a href="/masjidly/admin/sponsorships.php">Iftar pledges</a>
  </nav>
<?php endif; ?>

<main>
<?php if (isset($_SESSION['message'])): ?>
  <div class="<?= e($_SESSION['kind']) ?>"><?= e($_SESSION['message']) ?></div>
  <?php unset($_SESSION['message'], $_SESSION['kind']);   // show it only once ?>
<?php endif; ?>
