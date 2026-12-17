<?php
$current = 'flights';
$pageTitle = 'Flight deals — ' . bf_setting('site_name');
$pageDescription = 'Discounted airline tickets from Australia with Qantas, Virgin Australia and Jetstar.';
$flights = DB::all("SELECT * FROM packages WHERE type = 'flight' AND active = 1 ORDER BY sort_order ASC");
$airlines = array_values(array_unique(array_filter(array_column($flights, 'airline'))));
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/flights.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Fly from Australia</p>
    <h1>Get your airline ticket at <em>up to 30% off</em></h1>
    <p class="page-hero-sub">Discounted fares on popular routes. Tell us your dates and we will check the lowest available fare — including baggage.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <div class="airline-row">
      <?php foreach ($airlines as $a): ?>
        <span class="airline-pill"><?= e($a) ?></span>
      <?php endforeach; ?>
      <span class="airline-note">Fares checked daily</span>
    </div>

    <div class="pkg-grid">
      <?php foreach ($flights as $f): ?>
        <?php bf_package_card($f, 'Check fare'); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-sky">
  <div class="container narrow center">
    <p class="eyebrow">Flight only</p>
    <h2>Cheaper fares are often <em>one phone call away</em></h2>
    <p class="lede">Airline prices change through the day. Send your route and dates and we will come back with the best fare we can find — including checked baggage.</p>
    <a class="btn btn-gold btn-lg" href="<?= e(bf_url('quote?trip=flight')) ?>">Request a fare check</a>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
