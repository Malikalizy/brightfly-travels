<?php
$current = 'cruises';
$pageTitle = 'Cruises — ' . bf_setting('site_name');
$pageDescription = 'Cruises sailing from Australia and nearby ports, with up to 30% off selected sailings.';
$cruises = DB::all("SELECT * FROM packages WHERE type = 'cruise' AND active = 1 ORDER BY sort_order ASC");
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero page-hero-sky">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/cruise.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Set sail from Australia</p>
    <h1>Cruises for every <em>kind of traveller</em></h1>
    <p class="page-hero-sub">Sail from Sydney, Brisbane, Melbourne or Singapore. Choose a sailing and ask us for the best available offer — cabin prices move daily.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <div class="pkg-grid">
      <?php foreach ($cruises as $c): ?>
        <?php bf_package_card($c, 'Check price'); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-cream">
  <div class="container cruise-perks">
    <article class="perk reveal">
      <h3>Cabin types explained</h3>
      <p>Inside, ocean view, balcony and suite — we show the real difference in price and space before you choose.</p>
    </article>
    <article class="perk reveal" data-delay="1">
      <h3>Drinks &amp; dining packages</h3>
      <p>We tell you when a drinks package is worth it and when it is cheaper to pay as you go.</p>
    </article>
    <article class="perk reveal" data-delay="2">
      <h3>Shore days planned</h3>
      <p>Optional tours in each port, with enough time back on board before departure.</p>
    </article>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
