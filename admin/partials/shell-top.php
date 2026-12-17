<?php
/** Shared admin shell. Expects $title, $active, optional $pageActions. */
$admin = bf_require_admin();
$title = $title ?? 'Dashboard';
$active = $active ?? 'dashboard';
$flash = bf_flash();
$siteName = bf_setting('site_name', 'Australia Brightfly Travel');
$nav = [
    'dashboard' => ['Dashboard', 'dashboard.php', 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z'],
    'leads' => ['Signups &amp; leads', 'leads.php', 'M4 5h16v14H4zM4 7l8 6 8-6'],
    'packages' => ['Packages &amp; prices', 'packages.php', 'M3 7h18v12H3zM8 7V5h8v2M3 12h18'],
    'offers' => ['Offers', 'offers.php', 'M20 12l-8 8-8-8 8-8 8 8ZM12 8v8'],
    'media' => ['Photos &amp; logo', 'media.php', 'M3 5h18v14H3zM3 15l5-5 4 4 3-3 6 6'],
    'settings' => ['Settings', 'settings.php', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.3 1a7 7 0 0 0-1.7-1L14.5 3h-5l-.4 2.6a7 7 0 0 0-1.7 1l-2.3-1-2 3.4L5 11a7 7 0 0 0 0 2l-2 1.5 2 3.4 2.3-1a7 7 0 0 0 1.7 1l.4 2.6h5l.4-2.6a7 7 0 0 0 1.7-1l2.3 1 2-3.4-2-1.5a7 7 0 0 0 .1-1Z'],
];
$newLeads = (int) DB::value("SELECT COUNT(*) FROM leads WHERE status = 'new'");
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — <?= e($siteName) ?> admin</title>
<link rel="icon" href="<?= e(bf_image(bf_setting('favicon'), 'assets/img/logo.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..600&family=Inter:wght@300..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(bf_asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-side" id="adminSide">
    <a class="admin-brand" href="<?= e(bf_url()) ?>" target="_blank" rel="noopener">
      <img src="<?= e(bf_image(bf_setting('logo'), 'assets/img/logo.png')) ?>" alt="" width="44" height="44">
      <span>
        <strong>BrightFly</strong>
        <small>Admin</small>
      </span>
    </a>

    <nav class="admin-nav" aria-label="Admin">
      <?php foreach ($nav as $key => [$label, $href, $path]): ?>
        <a class="admin-nav-link<?= $active === $key ? ' is-active' : '' ?>" href="<?= e(bf_url('admin/' . $href)) ?>">
          <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="<?= $path ?>" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span><?= $label ?></span>
          <?php if ($key === 'leads' && $newLeads > 0): ?><em class="badge"><?= $newLeads ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="admin-side-foot">
      <a class="admin-side-link" href="<?= e(bf_url()) ?>" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M10 4H4v16h16v-6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        View website
      </a>
      <a class="admin-side-link" href="<?= e(bf_url('admin/logout.php')) ?>">
        <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M15 12H4m0 0 4-4m-4 4 4 4M13 4h7v16h-7" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Sign out
      </a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-top">
      <button class="admin-menu-btn" id="adminMenuBtn" aria-label="Open menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
      <div class="admin-top-titles">
        <h1><?= $title ?></h1>
        <p><?= e(date('l, j F Y')) ?> · signed in as <strong><?= e($admin['username']) ?></strong></p>
      </div>
      <div class="admin-top-actions">
        <?= $pageActions ?? '' ?>
      </div>
    </header>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> admin-flash"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['force_password_change'])): ?>
      <div class="alert alert-warn admin-flash">
        Your account still uses the starter password. <a href="<?= e(bf_url('admin/settings.php#password')) ?>">Change it now</a>.
      </div>
    <?php endif; ?>

    <div class="admin-content">
