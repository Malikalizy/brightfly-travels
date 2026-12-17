<?php
/** Shared page shell for the public site. */
$siteName = bf_setting('site_name', 'Australia Brightfly Travel');
$pageTitle = $pageTitle ?? $siteName;
$pageDescription = $pageDescription ?? 'Holiday packages, cruises and discounted flights from Australia.';
$current = $current ?? 'home';
$navItems = [
    'home' => ['Home', ''],
    'packages' => ['Packages', 'packages'],
    'cruises' => ['Cruises', 'cruises'],
    'flights' => ['Flights', 'flights'],
    'offers' => ['Offers', 'offers'],
    'contact' => ['Contact', 'contact'],
];
?>
<!DOCTYPE html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<link rel="icon" href="<?= e(bf_image(bf_setting('favicon'), 'assets/img/logo.png')) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e(bf_image(bf_setting('hero_image'))) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..600&family=Inter:wght@300..700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(bf_asset('assets/css/site.css')) ?>">
<script>document.documentElement.classList.add('js');</script>
</head>
<body class="page-<?= e($current) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
  <div class="container topbar-inner">
    <span class="topbar-item"><span class="dot"></span><?= e(bf_setting('topbar_left')) ?></span>
    <span class="topbar-item topbar-right"><?= e(bf_setting('topbar_right')) ?></span>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="container nav-inner">
    <a class="brand" href="<?= e(bf_url()) ?>" aria-label="<?= e($siteName) ?> home">
      <img class="brand-logo" src="<?= e(bf_image(bf_setting('logo'), 'assets/img/logo.png')) ?>" alt="<?= e($siteName) ?> logo" width="52" height="52">
      <span class="brand-name">Australia Brightfly <em>Travel</em></span>
    </a>

    <nav class="nav-links" id="navLinks" aria-label="Main">
      <?php foreach ($navItems as $key => [$label, $path]): ?>
        <a class="nav-link<?= $current === $key ? ' is-active' : '' ?>" href="<?= e(bf_url($path)) ?>"<?= $current === $key ? ' aria-current="page"' : '' ?>>
          <span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
      <a class="btn btn-gold nav-cta-mobile" href="<?= e(bf_url('quote')) ?>">Get a quote</a>
    </nav>

    <div class="nav-actions">
      <a class="btn btn-quiet nav-signup" href="<?= e(bf_url('signup')) ?>">Sign up</a>
      <a class="btn btn-gold nav-quote" href="<?= e(bf_url('quote')) ?>">Get a quote</a>
      <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="navLinks">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>
<div class="nav-scrim" id="navScrim" hidden></div>
<main id="main">
