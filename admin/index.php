<?php
require dirname(__DIR__) . '/inc/bootstrap.php';

$admin = bf_auth_user();
if ($admin) {
    bf_redirect('admin/dashboard.php');
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $result = bf_login(bf_post('username'), (string) ($_POST['password'] ?? ''));
        if ($result['ok']) {
            $target = $_SESSION['after_login'] ?? 'admin/dashboard.php';
            unset($_SESSION['after_login']);
            if (!empty($result['admin']['must_change_password'])) {
                $_SESSION['force_password_change'] = true;
                bf_flash('Welcome. Please set a new password before you continue.', 'info');
                bf_redirect('admin/settings.php#password');
            }
            bf_redirect($target);
        }
        $error = $result['error'];
    }
}
$siteName = bf_setting('site_name', 'Australia Brightfly Travel');
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Staff sign in — <?= e($siteName) ?></title>
<link rel="icon" href="<?= e(bf_image(bf_setting('favicon'), 'assets/img/logo.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..600&family=Inter:wght@300..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(bf_asset('assets/css/admin.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-shell">
  <aside class="auth-aside">
    <a class="auth-brand" href="<?= e(bf_url()) ?>">
      <img src="<?= e(bf_image(bf_setting('logo'), 'assets/img/logo.png')) ?>" alt="" width="56" height="56">
      <span><?= e($siteName) ?></span>
    </a>
    <div class="auth-aside-copy">
      <p class="eyebrow">Staff area</p>
      <h1>Everything in one<br><em>calm place.</em></h1>
      <p>Update prices, publish offers, swap photos and download every signup — without touching code.</p>
      <ul class="auth-list">
        <li>Signups saved to your Google Sheet</li>
        <li>Prices and offers changed in seconds</li>
        <li>Logo and photos under your control</li>
      </ul>
    </div>
    <a class="auth-back" href="<?= e(bf_url()) ?>">← Back to website</a>
  </aside>

  <main class="auth-main">
    <form class="auth-card" method="post" action="<?= e(bf_url('admin/')) ?>">
      <?= bf_csrf_field() ?>
      <p class="eyebrow">Admin panel</p>
      <h2>Sign in</h2>
      <p class="auth-sub">Use the staff account for <?= e($siteName) ?>.</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if ($flash = bf_flash()): ?>
        <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : 'info') ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <label class="field">
        <span>Username</span>
        <input type="text" name="username" required autofocus autocomplete="username" value="<?= e(bf_post('username')) ?>">
      </label>
      <label class="field">
        <span>Password</span>
        <div class="pw-wrap">
          <input type="password" name="password" required autocomplete="current-password" id="loginPassword">
          <button type="button" class="pw-toggle" data-toggle-password="#loginPassword" aria-label="Show password">Show</button>
        </div>
      </label>

      <button class="btn btn-gold btn-block" type="submit">Sign in</button>
      <p class="auth-note">Protected area. Sign-in attempts are logged.</p>
    </form>
  </main>
</div>
<script src="<?= e(bf_asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
