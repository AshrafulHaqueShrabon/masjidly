<?php
// index.php - Features 7 and 8 (Member 3): the public home page.
// Today's jamaat times and the next changes (Feature 7), upcoming programs and the
// latest notices (Feature 8).
require_once __DIR__ . '/includes/init.php';

// Job 2: read the data.
// The times in effect today: for each prayer, its row with the latest start date up to today
$times = db_all("SELECT j.prayer,
                        TIME_FORMAT(j.jamaat_time, '%h:%i %p') AS jamaat,
                        j.effective_from, j.note
                 FROM jamaat_times j
                 WHERE j.effective_from = (SELECT MAX(j2.effective_from)
                                           FROM jamaat_times j2
                                           WHERE j2.prayer = j.prayer
                                             AND j2.effective_from <= CURDATE())
                 ORDER BY j.prayer");

// Changes that start later
$changes = db_all("SELECT prayer,
                          TIME_FORMAT(jamaat_time, '%h:%i %p') AS jamaat,
                          effective_from
                   FROM jamaat_times
                   WHERE effective_from > CURDATE()
                   ORDER BY effective_from, prayer");

// Programs that have not started yet
$programs = db_all("SELECT p.program_id, p.title, p.program_type, p.speaker,
                           DATE_FORMAT(p.starts_at, '%a %d %b, %h:%i %p') AS starts,
                           p.location
                    FROM programs p
                    WHERE p.program_type <> 'notice'
                      AND p.starts_at >= NOW()
                    ORDER BY p.starts_at");

// The five newest notices
$notices = db_all("SELECT title, description,
                          DATE_FORMAT(created_at, '%d %b %Y') AS posted_on
                   FROM programs
                   WHERE program_type = 'notice'
                   ORDER BY created_at DESC
                   LIMIT 5");

// Job 3: show the page.
$page_title = 'Home';
require __DIR__ . '/includes/header.php';
?>
<div class="hero">
  <h1>Assalamu alaikum</h1>
  <p>Prayer times, programs, funds and Ramadan iftar for our mosque, in one place.</p>
</div>

<div class="grid grid-2">
  <section class="card">
    <h2>Jamaat times today</h2>
    <p class="small muted"><?= date('l, j F Y') ?></p>
    <?php if (!$times): ?>
      <div class="empty">The jamaat times are not entered yet.</div>
    <?php else: ?>
      <table class="compact">
        <tbody>
        <?php foreach ($times as $t): ?>
          <tr>
            <td><?= e(label($t['prayer'])) ?></td>
            <td class="num"><strong><?= e($t['jamaat']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php foreach ($changes as $c): ?>
      <p class="small mt-1 mb-0">
        <span class="badge badge-blue">From <?= e(date('j M', strtotime($c['effective_from']))) ?></span>
        <?= e(label($c['prayer'])) ?> <?= e($c['jamaat']) ?>
      </p>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <h2>Notices</h2>
    <?php if (!$notices): ?>
      <p class="muted mb-0">No notices right now.</p>
    <?php else: ?>
      <?php foreach ($notices as $n): ?>
        <div class="notice">
          <strong><?= e($n['title']) ?></strong>
          <span class="small muted">&middot; <?= e($n['posted_on']) ?></span>
          <?php if ($n['description']): ?>
            <p class="mb-0"><?= nl2br(e($n['description'])) ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>

<h2>Upcoming programs</h2>
<?php if (!$programs): ?>
  <div class="empty">No programs are planned yet. Please check back soon.</div>
<?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($programs as $p): ?>
      <div class="card">
        <span class="badge badge-green"><?= e(label($p['program_type'])) ?></span>
        <h3 class="mt-1"><?= e($p['title']) ?></h3>
        <p class="mb-0"><?= e($p['starts']) ?></p>
        <p class="small muted mb-0">
          <?= e($p['speaker'] ?? '') ?><?= $p['speaker'] && $p['location'] ? ' &middot; ' : '' ?><?= e($p['location'] ?? '') ?>
        </p>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="grid grid-2 mt-1">
  <a class="card linkcard" href="fund_progress.php">
    <h2>Fund progress</h2>
    <p class="muted mb-0">See how close each appeal is to its target.</p>
  </a>
  <a class="card linkcard" href="iftar_calendar.php">
    <h2>Sponsor an iftar</h2>
    <p class="muted mb-0">Pick a day of Ramadan and feed the people who break their fast at the mosque.</p>
  </a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
