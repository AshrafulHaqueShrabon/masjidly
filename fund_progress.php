<?php
// Feature 3: how close each fund is to its target. Anyone can open this page.
require 'includes/db.php';

// Funds without a target are left out
$funds = run("SELECT f.fund_name, f.target_amount,
                     COALESCE(SUM(d.amount), 0) AS raised,
                     ROUND(COALESCE(SUM(d.amount), 0) * 100 / f.target_amount, 1) AS percent
              FROM funds f
              LEFT JOIN donations d ON d.fund_id = f.fund_id
              WHERE f.target_amount IS NOT NULL
              GROUP BY f.fund_id, f.fund_name, f.target_amount
              ORDER BY percent DESC");

$title = 'Fund progress';
require 'includes/header.php';
?>
<h1>Fund progress</h1>
<div class="two-columns">
  <?php while ($f = mysqli_fetch_assoc($funds)): ?>
    <div class="card" style="margin:0">
      <h2><?= e($f['fund_name']) ?></h2>
      <progress value="<?= e($f['percent']) ?>" max="100"></progress>
      <p><strong><?= money($f['raised']) ?></strong> raised of <?= money($f['target_amount']) ?>
        (<?= e($f['percent']) ?>%)</p>
    </div>
  <?php endwhile; ?>
</div>
<p>Funds without a target are not shown here. Every fund's balance is on the <a href="report.php">report</a>.</p>
<?php require 'includes/footer.php'; ?>
