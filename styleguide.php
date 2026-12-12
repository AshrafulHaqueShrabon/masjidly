<?php
// styleguide.php - a reference page that shows every class in style.css.
// It is not linked from the menu. Open http://localhost/masjidly/styleguide.php,
// find the piece you need, and copy its HTML from this file into your page.
// Delete this file before the final demo if you like; nothing depends on it.
require_once __DIR__ . '/includes/init.php';

$page_title = 'Style guide';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Style guide</h1>
    <p class="lead">Every piece of the Masjidly look, with its class names. Copy the HTML from <code>styleguide.php</code>.</p>
  </div>
  <div class="actions">
    <a class="btn" href="#forms">A main button</a>
    <a class="btn btn-secondary" href="#tables">A second button</a>
  </div>
</div>

<h2 id="messages">Messages <span class="small muted">.flash.success / .error / .info / .warning</span></h2>
<div class="flash success">Donation saved. Receipt MSJ-000102 is ready.</div>
<div class="flash error">That fund has only Tk 4,500.00, so this expense was refused.</div>
<div class="flash info">Winter jamaat times start on 15 November.</div>
<div class="flash warning">The General Fund is lower than one month of salaries.</div>

<h2 id="buttons">Buttons <span class="small muted">.btn, .btn-secondary, .btn-danger, .btn-small, .btn-link</span></h2>
<div class="card">
  <p class="form-actions mb-0">
    <button type="button">Save</button>
    <button type="button" class="btn-secondary">Cancel</button>
    <button type="button" class="btn-danger">Delete</button>
    <button type="button" class="btn-small">Small</button>
    <button type="button" class="btn-link">A button that looks like a link</button>
    <button type="button" disabled>Disabled</button>
  </p>
</div>

<h2 id="badges">Badges <span class="small muted">.badge-green / -amber / -grey / -red / -blue</span></h2>
<div class="card">
  <span class="badge badge-green">paid</span>
  <span class="badge badge-amber">pledged</span>
  <span class="badge badge-grey">cancelled</span>
  <span class="badge badge-green">active</span>
  <span class="badge badge-grey">inactive</span>
  <span class="badge badge-blue">admin</span>
  <span class="badge badge-red">over budget</span>
</div>

<h2 id="tiles">Number tiles <span class="small muted">.tiles &gt; .tile (.warn, .bad)</span></h2>
<div class="tiles">
  <div class="tile">
    <div class="tile-label">Donations this month</div>
    <div class="tile-value"><?= money(48500) ?></div>
    <div class="tile-note">23 gifts</div>
  </div>
  <div class="tile warn">
    <div class="tile-label">Spent this month</div>
    <div class="tile-value"><?= money(31250) ?></div>
    <div class="tile-note">Expenses and salaries</div>
  </div>
  <div class="tile bad">
    <div class="tile-label">General Fund</div>
    <div class="tile-value"><?= money(6200) ?></div>
    <div class="tile-note">Below one month of salaries</div>
  </div>
</div>

<h2 id="tables">A table <span class="small muted">.table-wrap, th.num / td.num, td .actions, tfoot</span></h2>
<div class="filters">
  <div class="field">
    <label for="sg-filter">Filter as you type</label>
    <input type="search" id="sg-filter" data-filter="#sg-table" placeholder="Name or fund">
  </div>
</div>
<div class="table-wrap">
  <table id="sg-table">
    <thead>
      <tr><th>Date</th><th>Donor</th><th>Fund</th><th>Status</th><th class="num">Amount</th><th></th></tr>
    </thead>
    <tbody>
      <tr>
        <td class="nowrap">3 Nov 2026</td><td>Tanvir Ahmed</td><td>General Fund</td>
        <td><span class="badge badge-green">paid</span></td><td class="num"><?= money(1000) ?></td>
        <td><div class="actions"><a class="btn btn-small btn-secondary" href="#tables">Receipt</a></div></td>
      </tr>
      <tr>
        <td class="nowrap">1 Nov 2026</td><td>Anonymous</td><td>General Fund</td>
        <td><span class="badge badge-green">paid</span></td><td class="num"><?= money(23500) ?></td>
        <td><div class="actions"><a class="btn btn-small btn-secondary" href="#tables">Receipt</a></div></td>
      </tr>
      <tr>
        <td class="nowrap">28 Oct 2026</td><td>Alhaj Mosharraf Hossain</td><td>Construction Fund</td>
        <td><span class="badge badge-amber">pledged</span></td><td class="num"><?= money(50000) ?></td>
        <td>
          <form method="post" class="inline" data-confirm="Cancel this pledge?" action="#tables">
            <button type="submit" class="btn-small btn-danger">Cancel</button>
          </form>
        </td>
      </tr>
    </tbody>
    <tfoot>
      <tr><td colspan="4">Total</td><td class="num"><?= money(74500) ?></td><td></td></tr>
    </tfoot>
  </table>
</div>
<p class="small muted">The Cancel button asks first: its form has <code>data-confirm</code>. Nothing is sent from this page.</p>

<h2 id="forms">A form <span class="small muted">.card, .field, .form-row, .hint, .form-actions</span></h2>
<form class="card form-narrow" method="get" action="#forms">
  <div class="form-row">
    <div class="field">
      <label for="sg-fund">Fund</label>
      <select id="sg-fund" name="fund_id">
        <option>General Fund</option>
        <option>Construction Fund</option>
      </select>
    </div>
    <div class="field">
      <label for="sg-amount">Amount (Tk)</label>
      <input type="number" id="sg-amount" name="amount" min="1" step="0.01" placeholder="1000">
    </div>
  </div>
  <div class="form-row">
    <div class="field">
      <label for="sg-date">Date</label>
      <input type="date" id="sg-date" name="date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
      <div class="hint">Today or earlier</div>
    </div>
    <div class="field">
      <label for="sg-method">Method</label>
      <select id="sg-method" name="method">
        <option>cash</option><option>bkash</option><option>nagad</option><option>bank</option>
      </select>
    </div>
  </div>
  <div class="field">
    <label for="sg-note">Note</label>
    <textarea id="sg-note" name="note" placeholder="Optional"></textarea>
  </div>
  <div class="field">
    <label class="check"><input type="checkbox" name="active" checked> Active</label>
  </div>
  <div class="form-actions">
    <button type="submit">Save</button>
    <a class="btn btn-secondary" href="#forms">Cancel</a>
  </div>
</form>

<h2 id="progress">Progress bars <span class="small muted">.progress (.done)</span></h2>
<div class="card">
  <dl class="details">
    <dt>Construction Fund</dt>
    <dd><div class="progress"><span style="width: 38%"></span></div><span class="small muted">38% of <?= money(1500000) ?></span></dd>
    <dt>Madrasa Fund</dt>
    <dd><div class="progress done"><span style="width: 100%"></span></div><span class="small muted">Target reached</span></dd>
  </dl>
  <p class="small muted mt-1 mb-0">The width is the one place where a page sets a style itself, because it comes from the data.</p>
</div>

<h2 id="receipt">A printable box <span class="small muted">.receipt, .receipt-head, .details, data-print</span></h2>
<div class="card receipt">
  <div class="receipt-head">
    <div>
      <h1>Donation receipt</h1>
      <div class="muted">Masjidly &middot; Mohammadpur, Dhaka</div>
    </div>
    <div class="text-right">
      <div class="muted small">Receipt no.</div>
      <strong>MSJ-000102</strong>
    </div>
  </div>
  <dl class="details">
    <dt>Received from</dt><dd>Md. Jahangir Alam</dd>
    <dt>Fund</dt><dd>Construction Fund</dd>
    <dt>Date</dt><dd>4 November 2026</dd>
    <dt>Method</dt><dd>bKash</dd>
    <dt>Amount</dt><dd class="amount"><?= money(5000) ?></dd>
  </dl>
  <p class="form-actions no-print mt-1 mb-0">
    <button type="button" data-print>Print</button>
  </p>
</div>

<h2 id="empty">Empty lists <span class="small muted">.empty</span></h2>
<div class="empty">No donations between these dates.</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
