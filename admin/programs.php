<?php
// Feature 8: post programs (taleem, waz, classes, meetings) and short notices.
// A program needs a start time. A notice has none (NULL).
require '../includes/db.php';
admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['program_id'];

    if ($_POST['action'] === 'delete') {
        run("DELETE FROM programs WHERE program_id = ?", [$id]);
        go('programs.php', 'Removed.');
    }

    // action = save: program_id 0 means a new one. A notice has no time, speaker or place.
    $notice   = $_POST['program_type'] === 'notice';
    $starts   = $notice ? null : $_POST['starts_at'];
    $speaker  = $notice ? null : $_POST['speaker'];
    $location = $notice ? null : $_POST['location'];
    if ($starts === '') {
        go('programs.php', 'A program needs a date and time. Only a notice has none.', 'error');
    }
    if ($id == 0) {
        run("INSERT INTO programs (title, program_type, description, speaker, starts_at, location, posted_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$_POST['title'], $_POST['program_type'], $_POST['description'], $speaker,
             $starts, $location, $_SESSION['user_id']]);
    } else {
        run("UPDATE programs SET title = ?, program_type = ?, description = ?, speaker = ?, starts_at = ?, location = ?
             WHERE program_id = ?",
            [$_POST['title'], $_POST['program_type'], $_POST['description'], $speaker,
             $starts, $location, $id]);
    }
    go('programs.php', 'Saved.');
}

$programs = run("SELECT program_id, title, program_type, speaker, location,
                        DATE_FORMAT(starts_at, '%d %b %Y, %h:%i %p') AS starts
                 FROM programs
                 ORDER BY program_type = 'notice', starts_at DESC, created_at DESC");

// programs.php?edit=2 puts program 2 into the form
$edit = isset($_GET['edit']) ? run_one("SELECT * FROM programs WHERE program_id = ?", [$_GET['edit']]) : null;

$title = 'Programs and notices';
require '../includes/header.php';
?>
<h1>Programs and notices</h1>
<table>
  <tr><th>Title</th><th>Type</th><th>When</th><th>Speaker</th><th>Place</th><th></th></tr>
  <?php while ($p = mysqli_fetch_assoc($programs)): ?>
    <tr>
      <td><?= e($p['title']) ?></td>
      <td><?= e(label($p['program_type'])) ?></td>
      <td><?= e($p['starts'] ?? '-') ?></td>
      <td><?= e($p['speaker']) ?></td>
      <td><?= e($p['location']) ?></td>
      <td>
        <a href="programs.php?edit=<?= e($p['program_id']) ?>#form">Edit</a>
        <form method="post" class="row-form" onsubmit="return confirm('Remove this?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="program_id" value="<?= e($p['program_id']) ?>">
          <button type="submit" class="delete">Remove</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>

<div class="card" id="form">
  <h2><?= $edit ? 'Edit' : 'Post a program or notice' ?></h2>
  <form method="post" action="programs.php">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="program_id" value="<?= e($edit['program_id'] ?? 0) ?>">
    <label>Title <input name="title" maxlength="100" value="<?= e($edit['title'] ?? '') ?>" required></label>
    <label>Type
      <select name="program_type">
        <?php foreach (['taleem', 'waz', 'quran_class', 'meeting', 'notice'] as $t): ?>
          <option value="<?= $t ?>" <?= $t === ($edit['program_type'] ?? '') ? 'selected' : '' ?>><?= label($t) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label>Starts at (leave empty for a notice)
      <input type="datetime-local" name="starts_at" value="<?= e(substr($edit['starts_at'] ?? '', 0, 16)) ?>"></label>
    <label>Speaker (optional) <input name="speaker" maxlength="100" value="<?= e($edit['speaker'] ?? '') ?>"></label>
    <label>Place (optional) <input name="location" maxlength="100" value="<?= e($edit['location'] ?? '') ?>"></label>
    <label>Description <textarea name="description" rows="3"><?= e($edit['description'] ?? '') ?></textarea></label>
    <div class="actions">
      <button type="submit"><?= $edit ? 'Save changes' : 'Post' ?></button>
      <?php if ($edit): ?><a href="programs.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<?php require '../includes/footer.php'; ?>
