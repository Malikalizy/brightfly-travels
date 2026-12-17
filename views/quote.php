<?php
$current = 'quote';
$pageTitle = 'Get a quote — ' . bf_setting('site_name');
$pageDescription = 'Tell us about your trip and we will send a clear price within one business day.';
$destinations = DB::all("SELECT name FROM packages WHERE active = 1 AND type IN ('holiday','cruise') GROUP BY name ORDER BY name");
$preDestination = bf_get('destination');
$preTrip = bf_get('trip', 'holiday');
$preDate = bf_get('date');
$preOffer = bf_get('offer');
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero page-hero-compact">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/mountain.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Tell us about your trip</p>
    <h1>A clear price, <em>without the runaround</em></h1>
    <p class="page-hero-sub">Two minutes now saves hours of searching. A real planner replies within one business day.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container form-layout">
    <div class="form-card">
      <?php if ($preOffer): ?>
        <div class="notice notice-gold">Enquiring about: <strong><?= e($preOffer) ?></strong></div>
      <?php endif; ?>

      <form id="leadForm" class="lead-form" action="<?= e(bf_url('api/signup.php')) ?>" method="post" novalidate>
        <?= bf_csrf_field() ?>
        <input type="hidden" name="type" value="quote">
        <input type="hidden" name="form_started" value="<?= time() ?>">
        <div class="hp-field" aria-hidden="true">
          <label>Company<input type="text" name="company" tabindex="-1" autocomplete="off"></label>
        </div>

        <div class="field-grid">
          <label class="field">
            <span>Full name <em>*</em></span>
            <input type="text" name="name" required autocomplete="name" placeholder="e.g. Sarah Khan">
          </label>
          <label class="field">
            <span>Email <em>*</em></span>
            <input type="email" name="email" required autocomplete="email" placeholder="you@example.com">
          </label>
          <label class="field">
            <span>Phone <em>*</em></span>
            <input type="tel" name="phone" required autocomplete="tel" placeholder="04xx xxx xxx">
          </label>
          <label class="field">
            <span>City</span>
            <input type="text" name="city" autocomplete="address-level2" placeholder="Sydney">
          </label>
        </div>

        <div class="field-grid">
          <label class="field">
            <span>Trip type</span>
            <select name="trip_type">
              <option value="Holiday Package"<?= $preTrip === 'holiday' ? ' selected' : '' ?>>Holiday package</option>
              <option value="Cruise"<?= $preTrip === 'cruise' ? ' selected' : '' ?>>Cruise</option>
              <option value="Flight Only"<?= $preTrip === 'flight' ? ' selected' : '' ?>>Flight only</option>
            </select>
          </label>
          <label class="field">
            <span>Destination</span>
            <select name="destination">
              <option value="">Not sure yet</option>
              <?php foreach ($destinations as $d): ?>
                <option value="<?= e($d['name']) ?>"<?= $preDestination === $d['name'] ? ' selected' : '' ?>><?= e($d['name']) ?></option>
              <?php endforeach; ?>
              <option value="Somewhere else"<?= $preDestination === 'Somewhere else' ? ' selected' : '' ?>>Somewhere else</option>
            </select>
          </label>
          <label class="field">
            <span>Travel date</span>
            <input type="date" name="travel_date" min="<?= e(bf_today()) ?>" value="<?= e($preDate) ?>">
          </label>
          <label class="field">
            <span>Travellers</span>
            <input type="number" name="travellers" min="1" max="30" value="2" inputmode="numeric">
          </label>
        </div>

        <label class="field">
          <span>Budget per person</span>
          <select name="budget">
            <option value="Under $1,000">Under $1,000</option>
            <option value="$1,000 – $2,000" selected>$1,000 – $2,000</option>
            <option value="$2,000 – $3,500">$2,000 – $3,500</option>
            <option value="$3,500+">$3,500+</option>
            <option value="Not sure yet">Not sure yet</option>
          </select>
        </label>

        <label class="field">
          <span>Anything else we should know?</span>
          <textarea name="message" rows="4" placeholder="Dates that are flexible, resorts you like, special occasions, questions about visas…"></textarea>
        </label>

        <label class="check">
          <input type="checkbox" name="consent" value="1" required>
          <span>I agree to be contacted about this enquiry and accept the privacy terms.</span>
        </label>

        <button class="btn btn-gold btn-lg btn-block" type="submit" data-submit>
          Send my request
          <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <p class="form-note">Fields marked <em>*</em> are required. We never share your details.</p>
        <div class="form-alert" data-alert hidden></div>
      </form>
    </div>

    <aside class="form-aside">
      <div class="aside-card">
        <h2>Why request a quote?</h2>
        <ul class="check-list">
          <li>We compare options for your exact dates</li>
          <li>One price covering flights, hotel and transfers</li>
          <li>You speak with a real person</li>
          <li>No pressure and no booking fees</li>
        </ul>
      </div>
      <div class="aside-card aside-card-cream">
        <h3>Prefer to talk?</h3>
        <a class="aside-contact" href="tel:<?= e(preg_replace('/[^0-9+]/', '', bf_setting('phone'))) ?>"><?= e(bf_setting('phone')) ?></a>
        <a class="aside-contact" href="mailto:<?= e(bf_setting('email')) ?>"><?= e(bf_setting('email')) ?></a>
        <p class="aside-muted">Mon–Fri <?= e(bf_setting('hours_weekdays')) ?><br>Sat <?= e(bf_setting('hours_saturday')) ?></p>
        <p class="aside-muted">We aim to reply within 24 hours.</p>
      </div>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
