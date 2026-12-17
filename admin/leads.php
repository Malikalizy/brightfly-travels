<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();
$title = 'Signups & leads';
$active = 'leads';

$q = bf_get('q');
$type = bf_get('type');
$status = bf_get('status');
$openId = bf_int(bf_get('open'));

/* ------------------------------------------------------------- actions */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        bf_flash('Session expired. Please try again.', 'error');
        bf_redirect('admin/leads.php');
    }
    $action = bf_post('action');
    $id = bf_int(bf_post('id'));

    if ($action === 'delete' && $id) {
        DB::q('DELETE FROM leads WHERE id = ?', [$id]);
        bf_log((int) $admin['id'], 'lead_deleted', 'Lead #' . $id);
        bf_flash('Lead deleted.');
    } elseif ($action === 'status' && $id) {
        $new = bf_post('status');
        if (in_array($new, ['new', 'contacted', 'booked', 'closed'], true)) {
            DB::q('UPDATE leads SET status = ? WHERE id = ?', [$new, $id]);
            bf_log((int) $admin['id'], 'lead_status', 'Lead #' . $id . ' → ' . $new);
            bf_flash('Lead marked as ' . $new . '.');
        }
    } elseif ($action === 'resend' && $id) {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [$id]);
        if ($lead) {
            $res = bf_sheet_append($lead);
            if (!empty($res['ok'])) {
                DB::q('UPDATE leads SET sheet_synced = 1 WHERE id = ?', [$id]);
                bf_flash('Sent to Google Sheets.');
            } else {
                bf_flash('Could not sync: ' . ($res['error'] ?? 'unknown error'), 'error');
            }
        }
    }
    bf_redirect('admin/leads.php?' . http_build_query(array_filter(['q' => $q, 'type' => $type, 'status' => $status])));
}

if (bf_get('sync') === '1') {
    $res = bf_sheet_sync_all();
    if (!empty($res['skipped'])) {
        bf_flash('Google Sheets is not configured yet.', 'error');
    } elseif ($res['failed'] > 0) {
        bf_flash('Synced ' . $res['sent'] . ', failed ' . $res['failed'] . '. ' . $res['error'], 'error');
    } else {
        bf_flash('Synced ' . $res['sent'] . ' lead(s) to Google Sheets.');
    }
    bf_log((int) $admin['id'], 'sheet_sync', 'Sent ' . $res['sent'] . ' lead(s)');
    bf_redirect('admin/leads.php');
}

if (bf_get('test') === '1') {
    $res = bf_sheet_test();
    bf_flash($res['ok'] ? ($res['message'] ?? 'Connection works.') : ('Test failed: ' . $res['error']), $res['ok'] ? 'success' : 'error');
    bf_redirect('admin/leads.php');
}

/* ------------------------------------------------------------- query */
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR destination LIKE ? OR message LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if (in_array($type, ['signup', 'quote', 'contact'], true)) {
    $where[] = 'type = ?';
    $params[] = $type;
}
if (in_array($status, ['new', 'contacted', 'booked', 'closed'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}
$sql = 'SELECT * FROM leads' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 300';
$leads = DB::all($sql, $params);
$total = (int) DB::value('SELECT COUNT(*) FROM leads');
$filtered = count($leads);

$exportQuery = http_build_query(array_filter(['format' => 'xlsx', 'q' => $q, 'type' => $type, 'status' => $status]));
$pageActions = '<a class="btn btn-ghost btn-sm" href="' . e(bf_url('admin/export.php?' . $exportQuery)) . '">Download Excel</a>'
    . '<a class="btn btn-gold btn-sm" href="' . e(bf_url('admin/leads.php?sync=1')) . '">Sync to Google Sheet</a>';

require __DIR__ . '/partials/shell-top.php';
?>

<div class="toolbar">
  <form class="toolbar-form" method="get" action="<?= e(bf_url('admin/leads.php')) ?>">
    <label class="search">
      <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone or destination…">
    </label>
    <select name="type" aria-label="Filter by type">
      <option value="">All types</option>
      <option value="signup"<?= $type === 'signup' ? ' selected' : '' ?>>Signups</option>
      <option value="quote"<?= $type === 'quote' ? ' selected' : '' ?>>Quotes</option>
      <option value="contact"<?= $type === 'contact' ? ' selected' : '' ?>>Messages</option>
    </select>
    <select name="status" aria-label="Filter by status">
      <option value="">Any status</option>
      <?php foreach (['new', 'contacted', 'booked', 'closed'] as $s): ?>
        <option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline btn-sm" type="submit">Filter</button>
    <?php if ($q || $type || $status): ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/leads.php')) ?>">Clear</a>
    <?php endif; ?>
  </form>
  <div class="toolbar-right">
    <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/leads.php?test=1')) ?>">Test sheet</a>
    <a class="btn btn-outline btn-sm" href="<?= e(bf_url('admin/export.php?' . http_build_query(array_filter(['format' => 'csv', 'q' => $q, 'type' => $type, 'status' => $status])))) ?>">CSV</a>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2><?php if ($total === 0): ?>No signups yet<?php elseif ($filtered === $total): ?><?= number_format($total) ?> <?= $total === 1 ? 'lead' : 'leads' ?><?php else: ?><?= number_format($filtered) ?> of <?= number_format($total) ?> leads<?php endif; ?></h2>
    <span class="cell-muted">Newest first · showing up to 300</span>
  </div>

  <?php if ($leads): ?>
    <div class="lead-list">
      <?php foreach ($leads as $lead): ?>
        <details class="lead" id="lead-<?= (int) $lead['id'] ?>"<?= $openId === (int) $lead['id'] ? ' open' : '' ?>>
          <summary>
            <span class="lead-avatar"><?= e(mb_strtoupper(mb_substr($lead['name'], 0, 1))) ?></span>
            <span class="lead-main">
              <strong><?= e($lead['name']) ?></strong>
              <span class="lead-meta"><?= e($lead['email']) ?><?= $lead['phone'] ? ' · ' . e($lead['phone']) : '' ?></span>
            </span>
            <span class="tag tag-<?= e($lead['type']) ?>"><?= e(ucfirst($lead['type'])) ?></span>
            <span class="tag tag-status-<?= e($lead['status']) ?>"><?= e(ucfirst($lead['status'])) ?></span>
            <span class="lead-dest"><?= e($lead['destination'] ?: '—') ?></span>
            <span class="lead-date"><?= e(date('j M, H:i', strtotime($lead['created_at'] . ' UTC'))) ?></span>
            <span class="lead-sheet" title="<?= $lead['sheet_synced'] ? 'In Google Sheet' : 'Not synced yet' ?>"><?= $lead['sheet_synced'] ? '✓' : '•' ?></span>
          </summary>

          <div class="lead-body">
            <dl class="lead-grid">
              <div><dt>Phone</dt><dd><?= e($lead['phone'] ?: '—') ?></dd></div>
              <div><dt>City</dt><dd><?= e($lead['city'] ?: '—') ?></dd></div>
              <div><dt>Trip type</dt><dd><?= e($lead['trip_type'] ?: '—') ?></dd></div>
              <div><dt>Destination</dt><dd><?= e($lead['destination'] ?: '—') ?></dd></div>
              <div><dt>Travel date</dt><dd><?= e($lead['travel_date'] ?: '—') ?></dd></div>
              <div><dt>Travellers</dt><dd><?= e($lead['travellers'] ?: '—') ?></dd></div>
              <div><dt>Budget</dt><dd><?= e($lead['budget'] ?: '—') ?></dd></div>
              <div><dt>Source</dt><dd><?= e($lead['source']) ?> · <?= e($lead['ip']) ?></dd></div>
            </dl>
            <?php if ($lead['message']): ?>
              <div class="lead-message">
                <span>Message</span>
                <p><?= nl2br(e($lead['message'])) ?></p>
              </div>
            <?php endif; ?>

            <div class="lead-actions">
              <form method="post" class="inline-form">
                <?= bf_csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                <select name="status" aria-label="Set status">
                  <?php foreach (['new', 'contacted', 'booked', 'closed'] as $s): ?>
                    <option value="<?= $s ?>"<?= $lead['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-outline btn-xs" type="submit">Update</button>
              </form>

              <a class="btn btn-ghost btn-xs" href="mailto:<?= e($lead['email']) ?>">Email</a>
              <?php if ($lead['phone']): ?>
                <a class="btn btn-ghost btn-xs" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $lead['phone'])) ?>">Call</a>
              <?php endif; ?>

              <form method="post" class="inline-form">
                <?= bf_csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                <button class="btn btn-ghost btn-xs" type="submit">Send to sheet</button>
              </form>

              <form method="post" class="inline-form" onsubmit="return confirm('Delete this lead permanently?');">
                <?= bf_csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                <button class="btn btn-danger btn-xs" type="submit">Delete</button>
              </form>
            </div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty">
      <?php if ($total === 0): ?>
        <h3>No signups yet</h3>
        <p>Every signup and quote request from the website lands here and in your Google Sheet.</p>
        <a class="btn btn-gold btn-sm" href="<?= e(bf_url('signup')) ?>" target="_blank" rel="noopener">Open the signup form</a>
      <?php else: ?>
        <h3>No leads match that filter</h3>
        <p>Try clearing the search or widening the type and status filters.</p>
        <a class="btn btn-gold btn-sm" href="<?= e(bf_url('admin/leads.php')) ?>">Reset filters</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
