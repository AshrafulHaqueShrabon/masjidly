<?php
// Feature 8: create all the days of one Ramadan, and set how many people are expected each day.
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'people') {
        if ($_POST['expected_people'] < 1) {
            go('ramadan.php', 'At least one person must be expected.', 'error');
        }
        run("UPDATE ramadan_days SET expected_people = ? WHERE day_id = ?", [$_POST['expected_people'], $_POST['day_id']]);
        go('ramadan.php?year=' . urlencode($_POST['year']), 'Saved.');
    }

    if ($_POST['action'] === 'create') {
        // One transaction: all the days are saved, or none of them
        mysqli_begin_transaction($conn);
        try {
            for ($n = 1; $n <= $_POST['days']; $n++) {
                $date = date('Y-m-d', strtotime($_POST['first_day'] . ' +' . ($n - 1) . ' days'));
                run("INSERT INTO ramadan_days (hijri_year, day_number, greg_date, expected_people) VALUES (?, ?, ?, ?)",
                    [$_POST['hijri_year'], $n, $date, $_POST['expected_people']]);
            }
            mysqli_commit($conn);
        } catch (mysqli_sql_exception $ex) {
            mysqli_rollback($conn);
            go('ramadan.php', 'Nothing was saved: this year or one of its dates already exists.', 'error');
        }
        go('ramadan.php?year=' . urlencode($_POST['hijri_year']), 'All the days are created.');
    }
}

$years = run("SELECT DISTINCT hijri_year FROM ramadan_days ORDER BY hijri_year DESC");
$year  = $_GET['year'] ?? run_one("SELECT MAX(hijri_year) AS y FROM ramadan_days")['y'];   // the latest one

$days = run("SELECT r.day_id, r.day_number, DATE_FORMAT(r.greg_date, '%a %d %b %Y') AS date, r.expected_people,
                    COALESCE(SUM(s.people_covered), 0) AS covered
             FROM ramadan_days r
             LEFT JOIN iftar_sponsorships s ON s.day_id = r.day_id AND s.status <> 'cancelled'
             WHERE r.hijri_year = ?
             GROUP BY r.day_id, r.day_number, r.greg_date, r.expected_people
             ORDER BY r.day_number", [$year]);

$title = 'Ramadan days';
require '../includes/header.php';
?>
<h1>Ramadan days</h1>
<div class="card">
  <h2>Set up a new Ramadan</h2>
  <form method="post" class="filter">
    <input type="hidden" name="action" value="create">
    <label>Hijri year <input type="number" name="hijri_year" min="1400" max="1600" value="<?= $year ? $year + 1 : 1448 ?>" required></label>
    <label>1st of Ramadan <input type="date" name="first_day" required></label>
    <label>Days <select name="days"><option>30</option><option>29</option></select></label>
    <label>People each day <input type="number" name="expected_people" min="1" value="150" required></label>
    <button type="submit">Create the days</button>
  </form>
</div>

<form method="get" class="filter">
  <label>Show year
    <select name="year">
      <?php while ($y = mysqli_fetch_assoc($years)): ?>
        <option <?= $y['hijri_year'] == $year ? 'selected' : '' ?>><?= e($y['hijri_year']) ?></option>
      <?php endwhile; ?>
    </select></label>
  <button type="submit">Show</button>
</form>

<table>
  <tr><th>Day</th><th>Date</th><th class="number">Covered by pledges</th><th>People expected</th></tr>
  <?php while ($d = mysqli_fetch_assoc($days)): ?>
    <tr>
      <td><?= e($d['day_number']) ?></td>
      <td><?= e($d['date']) ?></td>
      <td class="number"><?= e($d['covered']) ?></td>
      <td>
        <form method="post" class="row-form">
          <input type="hidden" name="action" value="people">
          <input type="hidden" name="year" value="<?= e($year) ?>">
          <input type="hidden" name="day_id" value="<?= e($d['day_id']) ?>">
          <input type="number" name="expected_people" min="1" value="<?= e($d['expected_people']) ?>" aria-label="People expected" required>
          <button type="submit">Save</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
