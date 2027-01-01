<?php
// Feature 7: jamaat times. Each change is a new row with the date it starts,
// so old times stay as history and changes can be entered ahead of time.
require '../includes/db.php';
admin_only();

$prayers = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'jumuah'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add') {
        if ($_POST['effective_from'] < date('Y-m-d')) {
            go('jamaat.php', 'The start date must be today or later.', 'error');
        }
        try {
            run("INSERT INTO jamaat_times (prayer, jamaat_time, effective_from, note, set_by) VALUES (?, ?, ?, ?, ?)",
                [$_POST['prayer'], $_POST['jamaat_time'], $_POST['effective_from'], $_POST['note'], $_SESSION['user_id']]);
        } catch (mysqli_sql_exception $ex) {   // UNIQUE (prayer, effective_from)
            go('jamaat.php', 'This prayer already has a time starting on that date.', 'error');
        }
        go('jamaat.php', 'Jamaat time saved.');
    }

    if ($_POST['action'] === 'correct') {
        run("UPDATE jamaat_times SET jamaat_time = ?, note = ?, set_by = ? WHERE jamaat_id = ?",
            [$_POST['jamaat_time'], $_POST['note'], $_SESSION['user_id'], $_POST['jamaat_id']]);
        go('jamaat.php', 'Jamaat time corrected.');
    }

    if ($_POST['action'] === 'delete') {   // only a change that has not started yet
        run("DELETE FROM jamaat_times WHERE jamaat_id = ? AND effective_from > CURDATE()", [$_POST['jamaat_id']]);
        go('jamaat.php', 'Planned change deleted.');
    }
}

// jamaat.php?prayer=fajr shows the history of one prayer; empty = all prayers
$prayer = $_GET['prayer'] ?? '';
$times = run("SELECT j.jamaat_id, j.prayer, TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat,
                     j.effective_from, j.note, u.full_name AS set_by,
                     j.effective_from > CURDATE() AS planned
              FROM jamaat_times j
              JOIN users u ON u.user_id = j.set_by
              WHERE ? = '' OR j.prayer = ?
              ORDER BY j.effective_from DESC, j.jamaat_time", [$prayer, $prayer]);

// jamaat.php?edit=5 puts row 5 into the form
$edit = isset($_GET['edit']) ? run_one("SELECT * FROM jamaat_times WHERE jamaat_id = ?", [$_GET['edit']]) : null;

$title = 'Jamaat times';
require '../includes/header.php';
?>
<h1>Jamaat times</h1>
<p>A time is used from its start date until a newer one starts for that prayer.</p>

<div class="card" id="form">
  <h2><?= $edit ? 'Correct ' . e(label($edit['prayer'])) . ' from ' . e($edit['effective_from']) : 'Add a time' ?></h2>
  <form method="post" action="jamaat.php">
    <?php if ($edit): ?>
      <input type="hidden" name="action" value="correct">
      <input type="hidden" name="jamaat_id" value="<?= e($edit['jamaat_id']) ?>">
    <?php else: ?>
      <input type="hidden" name="action" value="add">
      <label>Prayer
        <select name="prayer">
          <?php foreach ($prayers as $p): ?><option value="<?= $p ?>"><?= label($p) ?></option><?php endforeach; ?>
        </select></label>
      <label>Starts on <input type="date" name="effective_from" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
    <?php endif; ?>
    <label>Jamaat time <input type="time" name="jamaat_time" value="<?= e(substr($edit['jamaat_time'] ?? '', 0, 5)) ?>" required></label>
    <label>Note (optional) <input name="note" maxlength="100" value="<?= e($edit['note'] ?? '') ?>"></label>
    <div class="actions">
      <button type="submit">Save</button>
      <?php if ($edit): ?><a href="jamaat.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<form method="get" class="filter">
  <label>Prayer
    <select name="prayer">
      <option value="">All prayers</option>
      <?php foreach ($prayers as $p): ?>
        <option value="<?= $p ?>" <?= $p === $prayer ? 'selected' : '' ?>><?= label($p) ?></option>
      <?php endforeach; ?>
    </select></label>
  <button type="submit">Show</button>
</form>

<table>
  <tr><th>Starts on</th><th>Prayer</th><th>Jamaat time</th><th>Note</th><th>Set by</th><th></th></tr>
  <?php while ($t = mysqli_fetch_assoc($times)): ?>
    <tr>
      <td><?= e($t['effective_from']) ?><?= $t['planned'] ? ' (planned)' : '' ?></td>
      <td><?= e(label($t['prayer'])) ?></td>
      <td><?= e($t['jamaat']) ?></td>
      <td><?= e($t['note']) ?></td>
      <td><?= e($t['set_by']) ?></td>
      <td>
        <a href="jamaat.php?edit=<?= e($t['jamaat_id']) ?>#form">Correct</a>
        <?php if ($t['planned']): ?>
          <form method="post" class="row-form" onsubmit="return confirm('Delete this planned change?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="jamaat_id" value="<?= e($t['jamaat_id']) ?>">
            <button type="submit" class="delete">Delete</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
<?php require '../includes/footer.php'; ?>
