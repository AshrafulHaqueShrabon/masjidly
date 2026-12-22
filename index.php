<?php
// Home page (features 7 and 8): today's jamaat times, coming changes, notices and programs.
require 'includes/db.php';

// For each prayer, the row with the latest start date that is not in the future
$times = run("SELECT prayer, TIME_FORMAT(jamaat_time, '%h:%i %p') AS jamaat
              FROM jamaat_times j
              WHERE effective_from = (SELECT MAX(effective_from) FROM jamaat_times
                                      WHERE prayer = j.prayer AND effective_from <= CURDATE())
              ORDER BY jamaat_time");

// Changes that start later
$changes = run("SELECT prayer, TIME_FORMAT(jamaat_time, '%h:%i %p') AS jamaat,
                       DATE_FORMAT(effective_from, '%d %b %Y') AS starts
                FROM jamaat_times
                WHERE effective_from > CURDATE()
                ORDER BY effective_from, prayer");

// The five newest notices
$notices = run("SELECT title, description, DATE_FORMAT(created_at, '%d %b %Y') AS posted
                FROM programs
                WHERE program_type = 'notice'
                ORDER BY created_at DESC, program_id DESC
                LIMIT 5");

// Programs that have not started yet
$programs = run("SELECT title, program_type, description, speaker, location,
                        DATE_FORMAT(starts_at, '%d %b %Y, %h:%i %p') AS starts
                 FROM programs
                 WHERE program_type <> 'notice' AND starts_at >= NOW()
                 ORDER BY starts_at");

$title = 'Home';
require 'includes/header.php';
?>
<h1>Assalamualaikum</h1>

<div class="two-columns">
  <div class="card">
    <h2>Jamaat times today</h2>
    <table>
      <?php while ($t = mysqli_fetch_assoc($times)): ?>
        <tr><td><?= e(label($t['prayer'])) ?></td><td><?= e($t['jamaat']) ?></td></tr>
      <?php endwhile; ?>
    </table>
    <?php while ($c = mysqli_fetch_assoc($changes)): ?>
      <p>From <?= e($c['starts']) ?>: <?= e(label($c['prayer'])) ?> at <strong><?= e($c['jamaat']) ?></strong></p>
    <?php endwhile; ?>
  </div>

  <div class="card">
    <h2>Notices</h2>
    <?php while ($n = mysqli_fetch_assoc($notices)): ?>
      <p><strong><?= e($n['title']) ?></strong> (<?= e($n['posted']) ?>)<br><?= e($n['description']) ?></p>
    <?php endwhile; ?>
  </div>
</div>

<h2>Upcoming programs</h2>
<?php if (mysqli_num_rows($programs) === 0): ?>
  <p>No upcoming programs right now.</p>
<?php else: ?>
  <table>
    <tr><th>Program</th><th>Type</th><th>When</th><th>Speaker</th><th>Place</th><th>Details</th></tr>
    <?php while ($p = mysqli_fetch_assoc($programs)): ?>
      <tr>
        <td><?= e($p['title']) ?></td>
        <td><?= e(label($p['program_type'])) ?></td>
        <td><?= e($p['starts']) ?></td>
        <td><?= e($p['speaker']) ?></td>
        <td><?= e($p['location']) ?></td>
        <td><?= e($p['description']) ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
