<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$title = 'Dashboard';
$active = 'dashboard';

$totalLeads = (int) DB::value('SELECT COUNT(*) FROM leads');
$newLeads = (int) DB::value("SELECT COUNT(*) FROM leads WHERE status = 'new'");
$weekLeads = (int) DB::value('SELECT COUNT(*) FROM leads WHERE created_at > ?', [gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
$signups = (int) DB::value("SELECT COUNT(*) FROM leads WHERE type = 'signup'");
$quotes = (int) DB::value("SELECT COUNT(*) FROM leads WHERE type = 'quote'");
$pkgCount = (int) DB::value('SELECT COUNT(*) FROM packages WHERE active = 1');
$offerCount = (int) DB::value('SELECT COUNT(*) FROM offers WHERE active = 1');
$recent = DB::all('SELECT * FROM leads ORDER BY id DESC LIMIT 6');
$activity = DB::all('SELECT * FROM activity ORDER BY id DESC LIMIT 6');
$unsynced = (int) DB::value('SELECT COUNT(*) FROM leads WHERE sheet_synced = 0');
$sheetReady = bf_sheet_ready();
$sheetMode = bf_sheet_mode();

$pageActions = '<a class="btn btn-ghost btn-sm" href="' . e(bf_url('admin/leads.php')) . '">View all leads</a>'
    . '<a class="btn btn-gold btn-sm" href="' . e(bf_url('admin/packages.php?new=1')) . '">Add package</a>';

require __DIR__ . '/partials/shell-top.php';
?>

<section class="stat-grid">
  <article class="stat-card">
    <span class="stat-label">Total signups</span>
    <strong class="stat-value"><?= number_format($totalLeads) ?></strong>
    <span class="stat-foot"><?= number_format($signups) ?> accounts · <?= number_format($quotes) ?> quotes</span>
  </article>
  <article class="stat-card stat-card-gold">
    <span class="stat-label">New this week</span>
    <strong class="stat-value"><?= number_format($weekLeads) ?></strong>
    <span class="stat-foot"><?= number_format($newLeads) ?> still marked new</span>
  </article>
  <article class="stat-card">
    <span class="stat-label">Live packages</span>
    <strong class="stat-value"><?= number_format($pkgCount) ?></strong>
    <span class="stat-foot"><a href="<?= e(bf_url('admin/packages.php')) ?>">Manage prices →</a></span>
  </article>
  <article class="stat-card stat-card-sky">
    <span class="stat-label">Active offers</span>
    <strong class="stat-value"><?= number_format($offerCount) ?></strong>
    <span class="stat-foot"><a href="<?= e(bf_url('admin/offers.php')) ?>">Manage offers →</a></span>
  </article>
</section>

<section class="panel-grid">
  <div class="panel">
    <div class="panel-head">
      <h2>Latest signups</h2>
      <a class="link-arrow" href="<?= e(bf_url('admin/leads.php')) ?>">Open leads</a>
    </div>
    <?php if ($recent): ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Name</th><th>Type</th><th>Destination</th><th>Received</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $lead): ?>
              <tr>
                <td>
                  <strong><?= e($lead['name']) ?></strong>
                  <span class="cell-sub"><?= e($lead['email']) ?></span>
                </td>
                <td><span class="tag tag-<?= e($lead['type']) ?>"><?= e(ucfirst($lead['type'])) ?></span></td>
                <td><?= e($lead['destination'] ?: '—') ?></td>
                <td class="cell-muted"><?= e(bf_date_human($lead['created_at'])) ?></td>
                <td class="cell-right">
                  <a class="btn btn-ghost btn-xs" href="<?= e(bf_url('admin/leads.php?open=' . $lead['id'])) ?>">Open</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty">
        <p>No signups yet. Once someone uses the signup or quote form they appear here and in your Google Sheet.</p>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Google Sheet sync</h2>
      <a class="link-arrow" href="<?= e(bf_url('admin/settings.php#sheet')) ?>">Set up</a>
    </div>
    <div class="sheet-status <?= $sheetReady ? 'is-on' : 'is-off' ?>">
      <span class="sheet-dot"></span>
      <div>
        <strong><?= $sheetReady ? 'Connected' : 'Not connected' ?></strong>
        <span><?= $sheetReady ? ($sheetMode === 'webhook' ? 'Apps Script webhook' : 'Service account') : 'Signups are saved here and queued for your sheet.' ?></span>
      </div>
    </div>
    <ul class="mini-list">
      <li><span>Waiting to sync</span><strong><?= number_format($unsynced) ?></strong></li>
      <li><span>Last sync</span><strong><?= $sheetLast = bf_setting('sheet_last_sync') ? e(date('j M, H:i', strtotime($sheetLast . ' UTC'))) : '—' ?></strong></li>
      <li><span>Download</span><strong><a href="<?= e(bf_url('admin/export.php?format=xlsx')) ?>">Excel</a> · <a href="<?= e(bf_url('admin/export.php?format=csv')) ?>">CSV</a></strong></li>
    </ul>
    <div class="panel-actions">
      <a class="btn btn-outline btn-sm" href="<?= e(bf_url('admin/leads.php?sync=1')) ?>">Sync now</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/settings.php#sheet')) ?>">Sheet settings</a>
    </div>
  </div>
</section>

<section class="panel-grid">
  <div class="panel">
    <div class="panel-head"><h2>Quick actions</h2></div>
    <div class="quick-grid">
      <a class="quick" href="<?= e(bf_url('admin/packages.php?new=1')) ?>">
        <span class="quick-icon">+</span>
        <strong>Add a package</strong>
        <span>New holiday, cruise or flight fare</span>
      </a>
      <a class="quick" href="<?= e(bf_url('admin/offers.php?new=1')) ?>">
        <span class="quick-icon">%</span>
        <strong>Publish an offer</strong>
        <span>Discount badge and valid-until date</span>
      </a>
      <a class="quick" href="<?= e(bf_url('admin/media.php')) ?>">
        <span class="quick-icon">◧</span>
        <strong>Change photos</strong>
        <span>Logo, hero image and gallery</span>
      </a>
      <a class="quick" href="<?= e(bf_url('admin/export.php?format=xlsx')) ?>">
        <span class="quick-icon">↓</span>
        <strong>Download signups</strong>
        <span>Excel file of every lead</span>
      </a>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Recent activity</h2></div>
    <?php if ($activity): ?>
      <ul class="timeline">
        <?php foreach ($activity as $a): ?>
          <li>
            <span class="timeline-dot"></span>
            <div>
              <strong><?= e(ucfirst(str_replace('_', ' ', $a['action']))) ?></strong>
              <?php if ($a['detail']): ?><span><?= e($a['detail']) ?></span><?php endif; ?>
              <em><?= e(date('j M H:i', strtotime($a['created_at'] . ' UTC'))) ?></em>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="empty"><p>Nothing logged yet.</p></div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
