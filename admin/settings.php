<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();
$title = 'Settings';
$active = 'settings';

$textKeys = [
    'site_name', 'tagline', 'hero_title', 'hero_subtitle', 'currency',
    'phone', 'whatsapp', 'email', 'address', 'abn', 'acn', 'since',
    'hours_weekdays', 'hours_saturday', 'hours_sunday',
    'topbar_left', 'topbar_right', 'facebook', 'instagram', 'site_url',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        bf_flash('Session expired. Please try again.', 'error');
        bf_redirect('admin/settings.php');
    }
    $action = bf_post('action');

    if ($action === 'general') {
        foreach ($textKeys as $key) {
            if (isset($_POST[$key])) {
                bf_set_setting($key, mb_substr(trim((string) $_POST[$key]), 0, 500));
            }
        }
        bf_log((int) $admin['id'], 'settings_general', 'Business details updated');
        bf_flash('Business details saved.');
        bf_redirect('admin/settings.php');
    }

    if ($action === 'sheet') {
        $mode = bf_post('sheet_mode');
        bf_set_setting('sheet_mode', in_array($mode, ['off', 'webhook', 'service_account'], true) ? $mode : 'off');
        bf_set_setting('sheet_webhook_url', trim(bf_post('sheet_webhook_url')));
        bf_set_setting('sheet_id', trim(bf_post('sheet_id')));
        bf_set_setting('sheet_tab', bf_post('sheet_tab', 'Leads') ?: 'Leads');
        if (bf_post('rotate_secret')) {
            bf_set_setting('sheet_webhook_secret', bin2hex(random_bytes(8)));
        }
        bf_log((int) $admin['id'], 'settings_sheet', 'Google Sheets mode: ' . bf_post('sheet_mode'));
        bf_flash('Google Sheets settings saved.');
        bf_redirect('admin/settings.php#sheet');
    }

    if ($action === 'upload_sa') {
        if (empty($_FILES['sa_file']) || ($_FILES['sa_file']['error'] ?? 1) !== UPLOAD_ERR_OK) {
            bf_flash('Choose the JSON key file downloaded from Google Cloud.', 'error');
            bf_redirect('admin/settings.php#sheet');
        }
        $json = json_decode((string) file_get_contents($_FILES['sa_file']['tmp_name']), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            bf_flash('That file does not look like a service-account key.', 'error');
            bf_redirect('admin/settings.php#sheet');
        }
        $target = bf_sa_path();
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        if (!move_uploaded_file($_FILES['sa_file']['tmp_name'], $target)) {
            bf_flash('Could not save the key file. Check folder permissions.', 'error');
            bf_redirect('admin/settings.php#sheet');
        }
        @chmod($target, 0600);
        @unlink(rtrim(bf_config('data_dir'), '/') . '/google-token.json');
        bf_set_setting('sheet_mode', 'service_account');
        bf_log((int) $admin['id'], 'settings_sa', 'Service account key uploaded');
        bf_flash('Service account key uploaded. Add the spreadsheet ID, then test the connection.');
        bf_redirect('admin/settings.php#sheet');
    }

    if ($action === 'remove_sa') {
        @unlink(bf_sa_path());
        @unlink(rtrim(bf_config('data_dir'), '/') . '/google-token.json');
        bf_flash('Service account key removed.');
        bf_redirect('admin/settings.php#sheet');
    }

    if ($action === 'test_sheet') {
        $res = bf_sheet_test();
        bf_flash($res['ok'] ? ($res['message'] ?? 'Connection works.') : ('Test failed: ' . $res['error']), $res['ok'] ? 'success' : 'error');
        bf_redirect('admin/settings.php#sheet');
    }

    if ($action === 'sync_sheet') {
        $res = bf_sheet_sync_all();
        if (!empty($res['skipped'])) {
            bf_flash('Choose a sync method first.', 'error');
        } else {
            bf_flash('Synced ' . $res['sent'] . ' lead(s)' . ($res['failed'] ? ', ' . $res['failed'] . ' failed: ' . $res['error'] : '.'));
        }
        bf_redirect('admin/settings.php#sheet');
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $row = DB::one('SELECT * FROM admins WHERE id = ?', [(int) $admin['id']]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            bf_flash('Current password is not correct.', 'error');
        } elseif (strlen($new) < 10) {
            bf_flash('Use at least 10 characters for the new password.', 'error');
        } elseif ($new !== $confirm) {
            bf_flash('The two new passwords do not match.', 'error');
        } elseif ($new === $current) {
            bf_flash('Choose a password different from the current one.', 'error');
        } else {
            DB::q('UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?', [
                password_hash($new, PASSWORD_DEFAULT), (int) $admin['id'],
            ]);
            unset($_SESSION['force_password_change']);
            bf_log((int) $admin['id'], 'password_changed', 'Admin password updated');
            bf_flash('Password updated.');
        }
        bf_redirect('admin/settings.php#password');
    }
}

$s = bf_settings(true);
$mode = $s['sheet_mode'] ?? 'off';
$sa = bf_sa_credentials();
$secret = bf_setting('sheet_webhook_secret');
if (!$secret) {
    $secret = bin2hex(random_bytes(8));
    bf_set_setting('sheet_webhook_secret', $secret);
}
$appsScript = <<<JS
const SECRET = '{$secret}';

function doPost(e) {
  try {
    const body = JSON.parse(e.postData.contents);
    if (body.secret !== SECRET) return ContentService.createTextOutput('forbidden');
    const book = SpreadsheetApp.getActiveSpreadsheet();
    const sheet = book.getSheetByName('Leads') || book.insertSheet('Leads');
    if (sheet.getLastRow() === 0) sheet.appendRow(body.columns);
    sheet.appendRow(body.values);
    return ContentService.createTextOutput('ok');
  } catch (err) {
    return ContentService.createTextOutput('error: ' + err);
  }
}

function doGet() {
  return ContentService.createTextOutput('BrightFly endpoint ready');
}
JS;

require __DIR__ . '/partials/shell-top.php';
?>

<nav class="settings-tabs">
  <a href="#business">Business details</a>
  <a href="#sheet">Google Sheets</a>
  <a href="#password">Password</a>
</nav>

<section class="panel" id="business">
  <div class="panel-head"><h2>Business details</h2></div>
  <form method="post" class="form-grid form-grid-wide">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="general">

    <div class="field-grid">
      <label class="field"><span>Site name</span><input type="text" name="site_name" value="<?= e(bf_setting('site_name')) ?>"></label>
      <label class="field"><span>Tagline</span><input type="text" name="tagline" value="<?= e(bf_setting('tagline')) ?>"></label>
      <label class="field"><span>Hero headline</span><input type="text" name="hero_title" value="<?= e(bf_setting('hero_title')) ?>"></label>
      <label class="field"><span>Currency code</span><input type="text" name="currency" value="<?= e(bf_setting('currency')) ?>"></label>
      <label class="field"><span>Phone</span><input type="text" name="phone" value="<?= e(bf_setting('phone')) ?>"></label>
      <label class="field"><span>WhatsApp</span><input type="text" name="whatsapp" value="<?= e(bf_setting('whatsapp')) ?>"></label>
      <label class="field"><span>Email</span><input type="email" name="email" value="<?= e(bf_setting('email')) ?>"></label>
      <label class="field"><span>Address</span><input type="text" name="address" value="<?= e(bf_setting('address')) ?>"></label>
      <label class="field"><span>ABN</span><input type="text" name="abn" value="<?= e(bf_setting('abn')) ?>"></label>
      <label class="field"><span>ACN</span><input type="text" name="acn" value="<?= e(bf_setting('acn')) ?>"></label>
      <label class="field"><span>Operating since</span><input type="text" name="since" value="<?= e(bf_setting('since')) ?>"></label>
      <label class="field"><span>Site URL (optional)</span><input type="url" name="site_url" value="<?= e(bf_setting('site_url')) ?>" placeholder="https://brightflytravels.com"></label>
      <label class="field"><span>Weekday hours</span><input type="text" name="hours_weekdays" value="<?= e(bf_setting('hours_weekdays')) ?>"></label>
      <label class="field"><span>Saturday hours</span><input type="text" name="hours_saturday" value="<?= e(bf_setting('hours_saturday')) ?>"></label>
      <label class="field"><span>Sunday hours</span><input type="text" name="hours_sunday" value="<?= e(bf_setting('hours_sunday')) ?>"></label>
      <label class="field"><span>Facebook URL</span><input type="url" name="facebook" value="<?= e(bf_setting('facebook')) ?>"></label>
      <label class="field"><span>Instagram URL</span><input type="url" name="instagram" value="<?= e(bf_setting('instagram')) ?>"></label>
      <label class="field"><span>Top bar — left</span><input type="text" name="topbar_left" value="<?= e(bf_setting('topbar_left')) ?>"></label>
      <label class="field"><span>Top bar — right</span><input type="text" name="topbar_right" value="<?= e(bf_setting('topbar_right')) ?>"></label>
    </div>

    <label class="field">
      <span>Hero subtitle</span>
      <textarea name="hero_subtitle" rows="3"><?= e(bf_setting('hero_subtitle')) ?></textarea>
    </label>

    <button class="btn btn-gold" type="submit">Save business details</button>
  </form>
</section>

<section class="panel" id="sheet">
  <div class="panel-head">
    <h2>Google Sheets sync</h2>
    <span class="tag <?= bf_sheet_ready() ? 'tag-on' : 'tag-off' ?>"><?= bf_sheet_ready() ? 'Connected' : 'Not connected' ?></span>
  </div>
  <p class="panel-intro">Every signup and quote request is stored on this server first. When a sync method is connected, each new lead is also appended to your Google Sheet, and you can download everything as Excel or CSV at any time.</p>

  <form method="post" class="sheet-form">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="sheet">

    <div class="mode-cards">
      <label class="mode-card">
        <input type="radio" name="sheet_mode" value="off"<?= $mode === 'off' ? ' checked' : '' ?>>
        <span class="mode-body">
          <strong>Off</strong>
          <span>Save signups on the server only. You can still download Excel/CSV.</span>
        </span>
      </label>
      <label class="mode-card">
        <input type="radio" name="sheet_mode" value="webhook"<?= $mode === 'webhook' ? ' checked' : '' ?>>
        <span class="mode-body">
          <strong>Apps Script webhook <em>easiest</em></strong>
          <span>Paste a small script into your Google Sheet and give us the URL.</span>
        </span>
      </label>
      <label class="mode-card">
        <input type="radio" name="sheet_mode" value="service_account"<?= $mode === 'service_account' ? ' checked' : '' ?>>
        <span class="mode-body">
          <strong>Service account <em>no code</em></strong>
          <span>Upload a Google Cloud key and share the sheet with it.</span>
        </span>
      </label>
    </div>

    <div class="mode-panel" data-mode="webhook">
      <h3>1. Create the endpoint</h3>
      <p>Open your Google Sheet → <strong>Extensions → Apps Script</strong>, paste this code, then <strong>Deploy → New deployment → Web app</strong> (execute as <em>Me</em>, access <em>Anyone</em>).</p>
      <div class="code-block">
        <button class="copy-btn" type="button" data-copy="#appsScriptCode">Copy</button>
        <pre id="appsScriptCode"><?= e($appsScript) ?></pre>
      </div>
      <h3>2. Paste the web app URL</h3>
      <label class="field">
        <span>Web app URL</span>
        <input type="url" name="sheet_webhook_url" value="<?= e(bf_setting('sheet_webhook_url')) ?>" placeholder="https://script.google.com/macros/s/AKfy…/exec">
      </label>
      <p class="hint">The secret above is already inside the script. Keep it private — it stops strangers writing to your sheet.</p>
      <label class="check"><input type="checkbox" name="rotate_secret" value="1"> <span>Rotate the secret (update the script afterwards)</span></label>
    </div>

    <div class="mode-panel" data-mode="service_account">
      <h3>1. Upload the key</h3>
      <p>In Google Cloud create a service account, enable the <strong>Google Sheets API</strong>, download a JSON key and upload it here.</p>
      <?php if ($sa): ?>
        <div class="alert alert-success">Key installed for <strong><?= e($sa['client_email']) ?></strong></div>
      <?php endif; ?>
      <label class="field">
        <span>Service account JSON key</span>
        <input type="file" name="sa_file" accept="application/json,.json">
      </label>
      <p class="hint">Share your Google Sheet with <strong><?= e($sa['client_email'] ?? 'the service account email') ?></strong> as an Editor.</p>

      <h3>2. Point at the sheet</h3>
      <label class="field">
        <span>Spreadsheet ID or full URL</span>
        <input type="text" name="sheet_id" value="<?= e(bf_setting('sheet_id')) ?>" placeholder="1AbC…  or https://docs.google.com/spreadsheets/d/1AbC…/edit">
      </label>
      <label class="field">
        <span>Tab name</span>
        <input type="text" name="sheet_tab" value="<?= e(bf_setting('sheet_tab', 'Leads')) ?>" placeholder="Leads">
      </label>
    </div>

    <div class="sheet-actions">
      <button class="btn btn-gold" type="submit">Save sync settings</button>
      <button class="btn btn-outline" type="submit" name="action" value="test_sheet">Test connection</button>
      <button class="btn btn-ghost" type="submit" name="action" value="sync_sheet">Sync all leads now</button>
    </div>
  </form>

  <div class="sheet-actions sheet-actions-secondary">
    <form method="post" class="inline-form">
      <?= bf_csrf_field() ?>
      <input type="hidden" name="action" value="upload_sa">
    </form>
    <?php if ($sa): ?>
      <form method="post" class="inline-form" onsubmit="return confirm('Remove the stored service-account key?');">
        <?= bf_csrf_field() ?>
        <input type="hidden" name="action" value="remove_sa">
        <button class="btn btn-danger btn-sm" type="submit">Remove stored key</button>
      </form>
    <?php endif; ?>
    <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/export.php?format=xlsx')) ?>">Download Excel</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/export.php?format=csv')) ?>">Download CSV</a>
  </div>
</section>

<section class="panel" id="password">
  <div class="panel-head"><h2>Password</h2></div>
  <p class="panel-intro">Use at least 10 characters. This account controls prices, photos and customer data.</p>
  <form method="post" class="form-grid form-grid-narrow">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <label class="field"><span>Current password</span><input type="password" name="current_password" required autocomplete="current-password"></label>
    <div class="field-grid">
      <label class="field"><span>New password</span><input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
      <label class="field"><span>Repeat new password</span><input type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></label>
    </div>
    <button class="btn btn-gold" type="submit">Update password</button>
  </form>
</section>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
