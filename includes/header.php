<?php
// includes/header.php - the top of every page. Set $page_title before including it.
$user     = current_user();
$is_admin = $user && $user['role'] === 'admin';
$in_admin = str_contains($_SERVER['SCRIPT_NAME'], '/admin/');

// One menu link, highlighted when it points to the page being shown.
function nav_link(string $path, string $label): string
{
    $url  = BASE_URL . '/' . $path;
    $here = ($url === $_SERVER['SCRIPT_NAME']) ? ' class="active" aria-current="page"' : '';
    return '<a href="' . e($url) . '"' . $here . '>' . e($label) . '</a>';
}

$role_badge = ['admin' => 'badge-blue', 'member' => 'badge-green', 'staff' => 'badge-amber'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Masjidly') ?> | Masjidly</title>
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <script src="<?= BASE_URL ?>/assets/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to the page content</a>

<header class="topbar">
  <div class="container topbar-inner">
    <a class="brand" href="<?= BASE_URL ?>/index.php">
      <svg class="logo" viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16 1.5l1.3 2.6-1.3 1.2-1.3-1.2z"/>
        <path d="M16 6c5.8 1.6 9.6 5.7 9.6 10.6v.9H6.4v-.9C6.4 11.7 10.2 7.6 16 6z"/>
        <rect x="4" y="19" width="24" height="2.6" rx="1"/>
        <path d="M6 23h20v7H19v-3.5a3 3 0 0 0-6 0V30H6z"/>
      </svg>
      Masjidly
    </a>
    <nav class="mainnav" aria-label="Main menu">
      <?= nav_link('index.php', 'Home') ?>
      <?= nav_link('fund_progress.php', 'Fund progress') ?>
      <?= nav_link('iftar_calendar.php', 'Iftar calendar') ?>
      <?= nav_link('report.php', 'Report') ?>
      <?php if ($user): ?>
        <?= nav_link('member/my_donations.php', 'My donations') ?>
      <?php endif; ?>
      <?php if ($is_admin): ?>
        <a href="<?= BASE_URL ?>/admin/dashboard.php"<?= $in_admin ? ' class="active"' : '' ?>>Admin</a>
      <?php endif; ?>
    </nav>
    <div class="account">
      <?php if ($user): ?>
        <span class="who"><?= e($user['full_name']) ?>
          <span class="badge <?= $role_badge[$user['role']] ?? '' ?>"><?= e($user['role']) ?></span></span>
        <a class="btn btn-small btn-light" href="<?= BASE_URL ?>/logout.php">Log out</a>
      <?php else: ?>
        <a class="link" href="<?= BASE_URL ?>/login.php">Log in</a>
        <a class="btn btn-small btn-light" href="<?= BASE_URL ?>/register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if ($is_admin && $in_admin): ?>
<nav class="adminbar" aria-label="Admin menu">
  <div class="container adminbar-inner">
    <div class="group" aria-label="Admin">
      <?= nav_link('admin/dashboard.php', 'Dashboard') ?>
      <?= nav_link('admin/users.php', 'Users') ?>
    </div>
    <div class="group" aria-label="Money in">
      <?= nav_link('admin/funds.php', 'Funds') ?>
      <?= nav_link('admin/donation_add.php', 'Record donation') ?>
      <?= nav_link('admin/donations.php', 'Donations') ?>
      <?= nav_link('admin/donor_history.php', 'Donors') ?>
    </div>
    <div class="group" aria-label="Money out">
      <?= nav_link('admin/expenses.php', 'Expenses') ?>
      <?= nav_link('admin/categories.php', 'Categories') ?>
      <?= nav_link('admin/staff.php', 'Staff') ?>
      <?= nav_link('admin/salaries.php', 'Salaries') ?>
    </div>
    <div class="group" aria-label="Mosque">
      <?= nav_link('admin/jamaat.php', 'Jamaat times') ?>
      <?= nav_link('admin/programs.php', 'Programs') ?>
      <?= nav_link('admin/ramadan.php', 'Ramadan') ?>
      <?= nav_link('admin/sponsorships.php', 'Iftar pledges') ?>
    </div>
  </div>
</nav>
<?php endif; ?>

<main id="main" class="container">
<?= show_flash() ?>
