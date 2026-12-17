<?php $siteName = bf_setting('site_name', 'Australia Brightfly Travel'); ?>
</main>

<section class="cta-band">
  <div class="container cta-inner">
    <div>
      <p class="eyebrow eyebrow-light">Ready when you are</p>
      <h2>Tell us where you want to go.<br><em>We will make it simple.</em></h2>
    </div>
    <div class="cta-actions">
      <a class="btn btn-gold btn-lg" href="<?= e(bf_url('quote')) ?>">Request a quote</a>
      <a class="btn btn-outline-light btn-lg" href="tel:<?= e(preg_replace('/[^0-9+]/', '', bf_setting('phone'))) ?>">Call <?= e(bf_setting('phone')) ?></a>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-wave" aria-hidden="true">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,48 C240,96 420,0 720,32 C1010,63 1200,96 1440,40 L1440,90 L0,90 Z" fill="currentColor"/></svg>
  </div>
  <div class="container footer-grid">
    <div class="footer-brand">
      <img class="footer-logo" src="<?= e(bf_image(bf_setting('logo'), 'assets/img/logo.png')) ?>" alt="<?= e($siteName) ?> logo" width="64" height="64">
      <p><?= e($siteName) ?> helps you find great holidays, cruises and flights from Australia.</p>
      <div class="footer-details">
        <strong><?= e($siteName) ?></strong>
        <span><?= e(bf_setting('address')) ?></span>
        <?php if (bf_setting('abn')): ?><span>ABN: <?= e(bf_setting('abn')) ?></span><?php endif; ?>
        <?php if (bf_setting('acn')): ?><span>ACN: <?= e(bf_setting('acn')) ?></span><?php endif; ?>
        <span>Operating since <?= e(bf_setting('since', '2017')) ?></span>
      </div>
    </div>

    <div class="footer-col">
      <h3>Explore</h3>
      <a href="<?= e(bf_url('packages')) ?>">Holiday packages</a>
      <a href="<?= e(bf_url('cruises')) ?>">Cruises</a>
      <a href="<?= e(bf_url('flights')) ?>">Flight deals</a>
      <a href="<?= e(bf_url('offers')) ?>">Current offers</a>
      <a href="<?= e(bf_url('quote')) ?>">Get a quote</a>
    </div>

    <div class="footer-col">
      <h3>Contact</h3>
      <a href="mailto:<?= e(bf_setting('email')) ?>"><?= e(bf_setting('email')) ?></a>
      <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', bf_setting('phone'))) ?>"><?= e(bf_setting('phone')) ?></a>
      <?php if (bf_setting('whatsapp')): ?>
        <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', bf_setting('whatsapp'))) ?>" target="_blank" rel="noopener">WhatsApp us</a>
      <?php endif; ?>
      <span class="footer-muted">Mon–Fri <?= e(bf_setting('hours_weekdays', '9am – 6pm')) ?></span>
      <span class="footer-muted">Sat <?= e(bf_setting('hours_saturday', '10am – 4pm')) ?></span>
      <span class="footer-muted">Sun <?= e(bf_setting('hours_sunday', 'Closed')) ?></span>
    </div>

    <div class="footer-col">
      <h3>Follow</h3>
      <?php if (bf_setting('facebook')): ?>
        <a href="<?= e(bf_setting('facebook')) ?>" target="_blank" rel="noopener">Facebook</a>
      <?php endif; ?>
      <?php if (bf_setting('instagram')): ?>
        <a href="<?= e(bf_setting('instagram')) ?>" target="_blank" rel="noopener">Instagram</a>
      <?php endif; ?>
      <a href="<?= e(bf_url('signup')) ?>">Create an account</a>
      <a href="<?= e(bf_url('admin/')) ?>" class="footer-staff">Staff login</a>
    </div>
  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
    <span>Prices are per person unless stated and subject to availability.</span>
  </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(bf_asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
