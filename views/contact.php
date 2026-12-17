<?php
$current = 'contact';
$pageTitle = 'Contact us — ' . bf_setting('site_name');
$pageDescription = 'Speak with a real travel planner in New South Wales. Phone, email or WhatsApp.';
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero page-hero-compact">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/singapore.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Contact</p>
    <h1>Talk to a <em>real person</em></h1>
    <p class="page-hero-sub">We answer the phone, reply to emails and keep you updated in plain English.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container form-layout">
    <div class="form-card">
      <h2 class="form-title">Send us a message</h2>
      <form id="leadForm" class="lead-form" action="<?= e(bf_url('api/signup.php')) ?>" method="post" novalidate>
        <?= bf_csrf_field() ?>
        <input type="hidden" name="type" value="contact">
        <input type="hidden" name="form_started" value="<?= time() ?>">
        <div class="hp-field" aria-hidden="true">
          <label>Company<input type="text" name="company" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="field-grid">
          <label class="field">
            <span>Full name <em>*</em></span>
            <input type="text" name="name" required autocomplete="name">
          </label>
          <label class="field">
            <span>Email <em>*</em></span>
            <input type="email" name="email" required autocomplete="email">
          </label>
          <label class="field">
            <span>Phone</span>
            <input type="tel" name="phone" autocomplete="tel">
          </label>
          <label class="field">
            <span>City</span>
            <input type="text" name="city" autocomplete="address-level2">
          </label>
        </div>

        <label class="field">
          <span>How can we help?</span>
          <textarea name="message" rows="5" placeholder="Ask about a package, a cruise, flight dates or an existing booking…"></textarea>
        </label>

        <label class="check">
          <input type="checkbox" name="consent" value="1" required>
          <span>I agree to be contacted about this message.</span>
        </label>

        <button class="btn btn-gold btn-lg btn-block" type="submit" data-submit>Send message</button>
        <div class="form-alert" data-alert hidden></div>
      </form>
    </div>

    <aside class="form-aside">
      <div class="aside-card">
        <h3>Call or email</h3>
        <a class="aside-contact" href="tel:<?= e(preg_replace('/[^0-9+]/', '', bf_setting('phone'))) ?>"><?= e(bf_setting('phone')) ?></a>
        <a class="aside-contact" href="mailto:<?= e(bf_setting('email')) ?>"><?= e(bf_setting('email')) ?></a>
        <?php if (bf_setting('whatsapp')): ?>
          <a class="btn btn-outline btn-block" href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', bf_setting('whatsapp'))) ?>" target="_blank" rel="noopener">Message on WhatsApp</a>
        <?php endif; ?>
      </div>

      <div class="aside-card aside-card-cream">
        <h3>Opening hours</h3>
        <dl class="hours">
          <div><dt>Monday – Friday</dt><dd><?= e(bf_setting('hours_weekdays')) ?></dd></div>
          <div><dt>Saturday</dt><dd><?= e(bf_setting('hours_saturday')) ?></dd></div>
          <div><dt>Sunday</dt><dd><?= e(bf_setting('hours_sunday')) ?></dd></div>
        </dl>
      </div>

      <div class="aside-card">
        <h3>Office</h3>
        <p class="aside-muted"><?= e(bf_setting('address')) ?></p>
        <p class="aside-muted">ABN <?= e(bf_setting('abn')) ?></p>
        <p class="aside-muted">Response time: within 24 hours on business days.</p>
      </div>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
