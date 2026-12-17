<?php
$current = 'offers';
$pageTitle = 'Current offers — ' . bf_setting('site_name');
$pageDescription = 'Current cruise, flight and holiday package offers from Australia Brightfly Travel.';
$offers = DB::all('SELECT * FROM offers WHERE active = 1 ORDER BY sort_order ASC, id DESC');
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero page-hero-gold">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/pool.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Limited time</p>
    <h1>Offers worth <em>planning around</em></h1>
    <p class="page-hero-sub">Real savings on selected sailings, fares and resorts. Ask us for the current price on your dates — offers change weekly.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <?php if ($offers): ?>
      <div class="offer-grid">
        <?php foreach ($offers as $o): ?>
          <?php bf_offer_card($o); ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <h2>New offers are being prepared</h2>
        <p>Ask us for the best current price on your dates — we will tell you honestly.</p>
        <a class="btn btn-gold" href="<?= e(bf_url('quote')) ?>">Request a quote</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-cream">
  <div class="container narrow center">
    <p class="eyebrow">Good to know</p>
    <h2>How our offers work</h2>
    <p class="lede">Offers apply to selected travel dates and are subject to availability at the time of booking. Prices are per person unless stated. We confirm everything in writing before you pay.</p>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
