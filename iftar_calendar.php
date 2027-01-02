<?php
// Feature 8: every day of Ramadan and how many people still need iftar.
// Anyone can look. Logged-in users can pledge (promise) to pay for a day.
require 'includes/db.php';

$cost = 80;   // suggested taka to feed one person

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    login_only();
    $day = run_one("SELECT day_number FROM ramadan_days WHERE day_id = ?", [$_POST['day_id']]);
    if (!$day || $_POST['people'] < 1 || $_POST['amount'] <= 0) {
        go('iftar_calendar.php', 'Enter how many people and the amount.', 'error');
    }
    run("INSERT INTO iftar_sponsorships (day_id, pledged_by, people_covered, pledged_amount) VALUES (?, ?, ?, ?)",
        [$_POST['day_id'], $_SESSION['user_id'], $_POST['people'], $_POST['amount']]);
    go('iftar_calendar.php', 'Your pledge for day ' . $day['day_number'] . ' is saved. Please pay the committee.');
}

$year = run_one("SELECT MAX(hijri_year) AS y FROM ramadan_days")['y'];   // the latest Ramadan

// People covered = all pledges for that day, except the cancelled ones
$days = run("SELECT r.day_id, r.day_number, DATE_FORMAT(r.greg_date, '%a %d %b %Y') AS date,
                    r.expected_people,
                    COALESCE(SUM(s.people_covered), 0) AS covered,
                    GREATEST(r.expected_people - COALESCE(SUM(s.people_covered), 0), 0) AS needed
             FROM ramadan_days r
             LEFT JOIN iftar_sponsorships s ON s.day_id = r.day_id AND s.status <> 'cancelled'
             WHERE r.hijri_year = ?
             GROUP BY r.day_id, r.day_number, r.greg_date, r.expected_people
             ORDER BY r.day_number", [$year]);

$logged_in = isset($_SESSION['user_id']);
$title = 'Iftar calendar';
require 'includes/header.php';
?>
<h1>Iftar calendar <?= $year ? '- Ramadan ' . e($year) : '' ?></h1>
<p>About <?= money($cost) ?> feeds one person.
  <?php if (!$logged_in): ?><a href="login.php">Log in</a> to pledge for a day.<?php endif; ?></p>

<table>
  <tr>
    <th>Day</th><th>Date</th><th class="number">Expected</th><th class="number">Covered</th>
    <th class="number">Still needed</th>
    <?php if ($logged_in): ?><th>Pledge (people, taka)</th><?php endif; ?>
  </tr>
  <?php while ($d = mysqli_fetch_assoc($days)): ?>
    <tr>
      <td><?= e($d['day_number']) ?></td>
      <td><?= e($d['date']) ?></td>
      <td class="number"><?= e($d['expected_people']) ?></td>
      <td class="number"><?= e($d['covered']) ?></td>
      <td class="number" data-sort="<?= e($d['needed']) ?>"><?= $d['needed'] == 0 ? 'Covered' : e($d['needed']) ?></td>
      <?php if ($logged_in): ?>
        <td>
          <?php if ($d['needed'] > 0): ?>
            <form method="post" class="row-form">
              <input type="hidden" name="day_id" value="<?= e($d['day_id']) ?>">
              <input type="number" name="people" min="1" max="<?= e($d['needed']) ?>" value="<?= e($d['needed']) ?>" aria-label="People" required>
              <input type="number" name="amount" min="1" value="<?= $d['needed'] * $cost ?>" aria-label="Amount in taka" required>
              <button type="submit">Pledge</button>
            </form>
          <?php endif; ?>
        </td>
      <?php endif; ?>
    </tr>
  <?php endwhile; ?>
</table>
<?php require 'includes/footer.php'; ?>
