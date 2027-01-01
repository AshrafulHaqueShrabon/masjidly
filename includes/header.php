<?php
// Marks the menu link of the page that is open, so style.css can highlight it.
// Example: here('staff.php', 'salary_history.php')
function here(...$files) {
    return in_array(basename($_SERVER['PHP_SELF']), $files) ? ' aria-current="page"' : '';
}
$is_admin = ($_SESSION['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Masjidly') ?> | Masjidly</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32' fill='none'%3E%3Crect width='32' height='32' rx='7' fill='%230a3a30'/%3E%3Cpath d='M6.5 27V20.5A19 19 0 0 1 16 4A19 19 0 0 1 25.5 20.5V27' stroke='%23e8c680' stroke-width='2.6'/%3E%3Cpath d='M12 27V20.9A8 8 0 0 1 16 14A8 8 0 0 1 20 20.9V27' stroke='%23e8c680' stroke-width='2.2' stroke-opacity='.75'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="/masjidly/style.css?v=7">
</head>
<body<?= $is_admin ? ' class="has-menu"' : '' ?>>
<header>
  <a class="brand" href="/masjidly/index.php">Masjidly</a>
  <nav>
    <a href="/masjidly/index.php"<?= here('index.php') ?>>Home</a>
    <a href="/masjidly/fund_progress.php"<?= here('fund_progress.php') ?>>Fund progress</a>
    <a href="/masjidly/iftar_calendar.php"<?= here('iftar_calendar.php') ?>>Iftar calendar</a>
    <a href="/masjidly/report.php"<?= here('report.php') ?>>Report</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="/masjidly/member/my_donations.php"<?= here('my_donations.php') ?>>My donations</a>
      <a href="/masjidly/logout.php">Log out (<?= e($_SESSION['name']) ?>)</a>
    <?php else: ?>
      <a href="/masjidly/login.php"<?= here('login.php') ?>>Log in</a>
      <a href="/masjidly/register.php"<?= here('register.php') ?>>Register</a>
    <?php endif; ?>
  </nav>
</header>

<?php if ($is_admin): ?>
  <nav class="admin-menu" aria-label="Admin">
    <div>
      <a href="/masjidly/admin/dashboard.php"<?= here('dashboard.php') ?>>Dashboard</a>
      <a href="/masjidly/admin/users.php"<?= here('users.php') ?>>Users</a>
      <span>Money</span>
      <a href="/masjidly/admin/funds.php"<?= here('funds.php') ?>>Funds</a>
      <a href="/masjidly/admin/donations.php"<?= here('donations.php', 'donation_add.php') ?>>Donations</a>
      <a href="/masjidly/admin/donor_history.php"<?= here('donor_history.php') ?>>Donors</a>
      <a href="/masjidly/admin/expenses.php"<?= here('expenses.php') ?>>Expenses</a>
      <a href="/masjidly/admin/categories.php"<?= here('categories.php') ?>>Categories</a>
      <span>People</span>
      <a href="/masjidly/admin/staff.php"<?= here('staff.php', 'salary_history.php') ?>>Staff</a>
      <a href="/masjidly/admin/salaries.php"<?= here('salaries.php') ?>>Salaries</a>
      <span>Mosque</span>
      <a href="/masjidly/admin/jamaat.php"<?= here('jamaat.php') ?>>Jamaat times</a>
      <a href="/masjidly/admin/programs.php"<?= here('programs.php') ?>>Programs</a>
      <a href="/masjidly/admin/ramadan.php"<?= here('ramadan.php') ?>>Ramadan</a>
      <a href="/masjidly/admin/sponsorships.php"<?= here('sponsorships.php') ?>>Iftar pledges</a>
    </div>
  </nav>
<?php endif; ?>

<main>
<?php if (isset($_SESSION['message'])): ?>
  <div class="<?= e($_SESSION['kind']) ?>"><?= e($_SESSION['message']) ?></div>
  <?php unset($_SESSION['message'], $_SESSION['kind']);   // show it only once ?>
<?php endif; ?>
