<?php
// admin/jamaat.php - Feature 7 (Member 3): jamaat times. Each change is a new row with the
// date it starts, so the history is kept and changes can be entered ahead of time.
require_once __DIR__ . '/../includes/init.php';
require_admin();

$prayers = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha', 'jumuah'];

// Job 1: a button was pressed -> change the data, then reload the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $prayer    = $_POST['prayer'] ?? 'fajr';
    $jamaat_id = (int) ($_POST['jamaat_id'] ?? 0);
    $time      = $_POST['jamaat_time'] ?? '';                  // "13:05" from <input type="time">
    $note      = trim($_POST['note'] ?? '') ?: null;
    $time_ok   = (bool) preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
    $me        = current_user()['user_id'];

    if ($action === 'add') {
        $effective_from = $_POST['effective_from'] ?? '';
        if (!in_array($prayer, $prayers, true) || !$time_ok) {
            flash('error', 'Choose a prayer and a time.');
        } elseif (!is_date($effective_from) || $effective_from < date('Y-m-d')) {
            flash('error', 'The start date must be today or later. Past times are kept as history.');
        } else {
            try {
                db_run("INSERT INTO jamaat_times (prayer, jamaat_time, effective_from, note, set_by)
                        VALUES (?, ?, ?, ?, ?)",
                       'ssssi', [$prayer, $time, $effective_from, $note, $me]);
                flash('success', label($prayer) . ' at ' . date('h:i A', strtotime($time))
                               . ' from ' . nice_date($effective_from) . ' is saved.');
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() !== 1062) {   // UNIQUE (prayer, effective_from)
                    throw $ex;
                }
                flash('error', label($prayer) . ' already has a time starting on ' . nice_date($effective_from)
                             . '. Edit that row instead.');
            }
        }
    }

    if ($action === 'update') {
        if (!$time_ok) {
            flash('error', 'Choose a time.');
        } else {
            db_run("UPDATE jamaat_times
                    SET jamaat_time = ?, note = ?, set_by = ?
                    WHERE jamaat_id = ?", 'ssii', [$time, $note, $me, $jamaat_id]);
            flash('success', 'The time is corrected.');
        }
    }

    if ($action === 'delete') {
        // Only a change that has not started yet can be deleted; started rows are history
        $stmt = db_run("DELETE FROM jamaat_times
                        WHERE jamaat_id = ?
                          AND effective_from > CURDATE()", 'i', [$jamaat_id]);
        if ($stmt->affected_rows === 0) {
            flash('error', 'This time has already started, so it is kept as history.');
        } else {
            flash('success', 'The planned change is deleted.');
        }
    }

    redirect('jamaat.php?prayer=' . urlencode(in_array($prayer, $prayers, true) ? $prayer : 'fajr'));
}

// Job 2: read the data.
// The times in effect today: for each prayer, its row with the latest start date up to today
$current = db_all("SELECT j.prayer,
                          TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat,
                          j.effective_from, j.note
                   FROM jamaat_times j
                   WHERE j.effective_from = (SELECT MAX(j2.effective_from)
                                             FROM jamaat_times j2
                                             WHERE j2.prayer = j.prayer
                                               AND j2.effective_from <= CURDATE())
                   ORDER BY j.prayer");

// Changes that start later
$upcoming = db_all("SELECT prayer,
                           TIME_FORMAT(jamaat_time, '%h:%i %p') AS jamaat,
                           effective_from
                    FROM jamaat_times
                    WHERE effective_from > CURDATE()
                    ORDER BY effective_from, prayer");

// The history of one prayer: jamaat.php?prayer=fajr
$prayer = $_GET['prayer'] ?? 'fajr';
if (!in_array($prayer, $prayers, true)) {
    $prayer = 'fajr';
}
$history = db_all("SELECT j.jamaat_id,
                          TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat,
                          j.effective_from, j.note,
                          u.full_name AS set_by
                   FROM jamaat_times j
                   JOIN users u ON u.user_id = j.set_by
                   WHERE j.prayer = ?
                   ORDER BY j.effective_from DESC", 's', [$prayer]);

// jamaat.php?edit=22 loads one row into the form (only its time and note can change)
$editing = null;
if (isset($_GET['edit'])) {
    $editing = db_one("SELECT jamaat_id, prayer, jamaat_time, effective_from, note
                       FROM jamaat_times
                       WHERE jamaat_id = ?", 'i', [(int) $_GET['edit']]);
}

// Job 3: show the page.
$page_title = 'Jamaat times';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Jamaat times</h1>
    <p class="lead">Enter a change with the date it starts. The home page always shows today's times.</p>
  </div>
  <div class="actions">
    <a class="btn btn-secondary" href="../index.php">Home page</a>
  </div>
</div>

<div class="grid grid-2">
  <section>
    <h2 class="mt-0">In effect today</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Prayer</th><th>Jamaat</th><th>Since</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($current as $c): ?>
          <tr>
            <td><?= e(label($c['prayer'])) ?></td>
            <td class="nowrap"><strong><?= e($c['jamaat']) ?></strong></td>
            <td class="nowrap"><?= e(nice_date($c['effective_from'])) ?></td>
            <td><?= e($c['note'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2>Coming changes</h2>
    <?php if (!$upcoming): ?>
      <div class="empty">No changes are planned.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>From</th><th>Prayer</th><th>Jamaat</th></tr></thead>
          <tbody>
          <?php foreach ($upcoming as $u): ?>
            <tr>
              <td class="nowrap"><?= e(nice_date($u['effective_from'])) ?></td>
              <td><?= e(label($u['prayer'])) ?></td>
              <td class="nowrap"><?= e($u['jamaat']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section>
    <?php if ($editing): ?>
      <form method="post" class="card" action="jamaat.php">
        <h2>Correct <?= e(label($editing['prayer'])) ?> from <?= e(nice_date($editing['effective_from'])) ?></h2>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="jamaat_id" value="<?= (int) $editing['jamaat_id'] ?>">
        <input type="hidden" name="prayer" value="<?= e($editing['prayer']) ?>">
        <div class="form-row">
          <div class="field">
            <label for="jamaat_time">Jamaat time</label>
            <input type="time" id="jamaat_time" name="jamaat_time" required
                   value="<?= e(substr($editing['jamaat_time'], 0, 5)) ?>">
          </div>
          <div class="field">
            <label for="note">Note</label>
            <input id="note" name="note" maxlength="100" placeholder="Optional" value="<?= e($editing['note'] ?? '') ?>">
          </div>
        </div>
        <div class="form-actions">
          <button type="submit">Save the correction</button>
          <a class="btn btn-secondary" href="jamaat.php?prayer=<?= e($editing['prayer']) ?>">Cancel</a>
        </div>
      </form>
    <?php else: ?>
      <form method="post" class="card" action="jamaat.php">
        <h2>Add a time change</h2>
        <input type="hidden" name="action" value="add">
        <div class="form-row">
          <div class="field">
            <label for="prayer">Prayer</label>
            <select id="prayer" name="prayer" required>
              <?php foreach ($prayers as $p): ?>
                <option value="<?= $p ?>" <?= $p === $prayer ? 'selected' : '' ?>><?= e(label($p)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="jamaat_time">Jamaat time</label>
            <input type="time" id="jamaat_time" name="jamaat_time" required>
          </div>
        </div>
        <div class="form-row">
          <div class="field">
            <label for="effective_from">Starts on</label>
            <input type="date" id="effective_from" name="effective_from" min="<?= date('Y-m-d') ?>" required
                   value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
          </div>
          <div class="field">
            <label for="note">Note</label>
            <input id="note" name="note" maxlength="100" placeholder="Optional">
          </div>
        </div>
        <div class="form-actions">
          <button type="submit">Save</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
</div>

<h2>History</h2>
<form method="get" class="filters">
  <div class="field">
    <label for="history-prayer">Prayer</label>
    <select id="history-prayer" name="prayer">
      <?php foreach ($prayers as $p): ?>
        <option value="<?= $p ?>" <?= $p === $prayer ? 'selected' : '' ?>><?= e(label($p)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn-secondary">Show</button>
</form>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>From</th><th>Jamaat</th><th>Note</th><th>Set by</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($history as $h): ?>
      <?php $future = $h['effective_from'] > date('Y-m-d'); ?>
      <tr>
        <td class="nowrap">
          <?= e(nice_date($h['effective_from'])) ?>
          <?php if ($future): ?><span class="badge badge-blue">planned</span><?php endif; ?>
        </td>
        <td class="nowrap"><?= e($h['jamaat']) ?></td>
        <td><?= e($h['note'] ?? '') ?></td>
        <td><?= e($h['set_by']) ?></td>
        <td>
          <div class="actions">
            <a class="btn btn-small btn-secondary" href="jamaat.php?prayer=<?= e($prayer) ?>&amp;edit=<?= (int) $h['jamaat_id'] ?>">Correct</a>
            <?php if ($future): ?>
              <form method="post" class="inline" data-confirm="Delete this planned change?">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="prayer" value="<?= e($prayer) ?>">
                <input type="hidden" name="jamaat_id" value="<?= (int) $h['jamaat_id'] ?>">
                <button type="submit" class="btn-small btn-danger">Delete</button>
              </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
