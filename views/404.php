<?php
$current = '404';
$pageTitle = 'Page not found — ' . bf_setting('site_name');
require __DIR__ . '/../partials/header.php';
?>
<section class="section thanks">
  <div class="container narrow center">
    <p class="eyebrow">404</p>
    <h1>That page has <em>flown away</em></h1>
    <p class="lede">The link may be old or mistyped. These pages are all still here:</p>
    <div class="thanks-actions">
      <a class="btn btn-gold" href="<?= e(bf_url('packages')) ?>">Packages</a>
      <a class="btn btn-outline" href="<?= e(bf_url('cruises')) ?>">Cruises</a>
      <a class="btn btn-outline" href="<?= e(bf_url('quote')) ?>">Get a quote</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
