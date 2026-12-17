<?php
$current = 'thank-you';
$pageTitle = 'Thank you — ' . bf_setting('site_name');
require __DIR__ . '/../partials/header.php';
?>
<section class="section thanks">
  <div class="container narrow center">
    <div class="thanks-mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="34" height="34"><path d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
    <p class="eyebrow">Request received</p>
    <h1>Thank you — <em>we are on it</em></h1>
    <p class="lede">Your details are with our team. A planner will reply within one business day, usually much sooner.</p>
    <div class="thanks-actions">
      <a class="btn btn-gold" href="<?= e(bf_url('packages')) ?>">Browse packages</a>
      <a class="btn btn-outline" href="<?= e(bf_url()) ?>">Back to home</a>
    </div>
    <p class="thanks-note">Need to add something? Call <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', bf_setting('phone'))) ?>"><?= e(bf_setting('phone')) ?></a> or email <a href="mailto:<?= e(bf_setting('email')) ?>"><?= e(bf_setting('email')) ?></a>.</p>
  </div>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
