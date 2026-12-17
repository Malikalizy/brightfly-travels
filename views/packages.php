<?php
$current = 'packages';
$pageTitle = 'Holiday packages — ' . bf_setting('site_name');
$pageDescription = 'Handpicked holiday packages from Australia. Flights, hotels and tours in one simple plan.';
$packages = DB::all("SELECT * FROM packages WHERE type = 'holiday' AND active = 1 ORDER BY featured DESC, sort_order ASC");
$regions = array_values(array_unique(array_filter(array_column($packages, 'region'))));
sort($regions);
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/beach.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Holiday packages</p>
    <h1>Flights, hotels and tours <em>in one easy plan</em></h1>
    <p class="page-hero-sub">Choose a destination below, or tell us where you would rather go. Prices are per person and we confirm the best available fare for your dates.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <div class="filter-row" role="group" aria-label="Filter by region">
      <button class="chip is-active" data-filter="all">All destinations</button>
      <?php foreach ($regions as $r): ?>
        <button class="chip" data-filter="<?= e($r) ?>"><?= e($r) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="pkg-grid" id="packageGrid">
      <?php foreach ($packages as $p): ?>
        <div class="filter-item" data-region="<?= e($p['region']) ?>">
          <?php bf_package_card($p); ?>
        </div>
      <?php endforeach; ?>
    </div>

    <p class="empty-note" id="emptyNote" hidden>No packages in that region yet — ask us and we will build one for you.</p>
  </div>
</section>

<section class="section section-sky">
  <div class="container narrow center">
    <p class="eyebrow">Something different?</p>
    <h2>We build <em>custom itineraries</em> too</h2>
    <p class="lede">Tell us your dates, budget and the kind of holiday you want. We will send back a clear plan with prices — usually within one business day.</p>
    <a class="btn btn-gold btn-lg" href="<?= e(bf_url('quote')) ?>">Start a custom quote</a>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
