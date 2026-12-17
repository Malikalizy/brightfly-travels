<?php
$current = 'signup';
$pageTitle = 'Create your traveller profile — ' . bf_setting('site_name');
$pageDescription = 'Sign up once and we will keep your travel details on file for faster quotes.';
$destinations = DB::all("SELECT name FROM packages WHERE active = 1 AND type IN ('holiday','cruise') GROUP BY name ORDER BY name");
require __DIR__ . '/../partials/header.php';
?>

<section class="page-hero page-hero-compact">
  <div class="page-hero-media"><img src="<?= e(bf_image('assets/img/fiji.jpg')) ?>" alt="" aria-hidden="true"></div>
  <div class="container page-hero-inner">
    <p class="eyebrow">Sign up</p>
    <h1>Faster quotes, <em>saved preferences</em></h1>
    <p class="page-hero-sub">Create your traveller profile once. Next time we already know your city, your travel style and who is coming along.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="container form-layout">
    <div class="form-card">
      <h2 class="form-title">Your details</h2>
      <form id="leadForm" class="lead-form" action="<?= e(bf_url('api/signup.php')) ?>" method="post" novalidate>
        <?= bf_csrf_field() ?>
        <input type="hidden" name="type" value="signup">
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
            <input type="text" name="city" autocomplete="address-level2" placeholder="Melbourne">
          </label>
        </div>

        <div class="field-grid">
          <label class="field">
            <span>Dream destination</span>
            <select name="destination">
              <option value="">Still deciding</option>
              <?php foreach ($destinations as $d): ?>
                <option value="<?= e($d['name']) ?>"><?= e($d['name']) ?></option>
              <?php endforeach; ?>
              <option value="Somewhere else">Somewhere else</option>
            </select>
          </label>
          <label class="field">
            <span>Usual trip type</span>
            <select name="trip_type">
              <option value="Holiday Package">Holiday package</option>
              <option value="Cruise">Cruise</option>
              <option value="Flight Only">Flight only</option>
            </select>
          </label>
          <label class="field">
            <span>Usual travellers</span>
            <input type="number" name="travellers" min="1" max="30" value="2" inputmode="numeric">
          </label>
          <label class="field">
            <span>Next trip (roughly)</span>
            <input type="date" name="travel_date" min="<?= e(bf_today()) ?>">
          </label>
        </div>

        <label class="field">
          <span>Tell us what you like</span>
          <textarea name="message" rows="4" placeholder="Beach or city, quiet resorts, family friendly, honeymoon, business class…"></textarea>
        </label>

        <label class="check">
          <input type="checkbox" name="consent" value="1" required>
          <span>I agree to be contacted about travel offers and accept the privacy terms.</span>
        </label>

        <button class="btn btn-gold btn-lg btn-block" type="submit" data-submit>
          Create my profile
          <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <p class="form-note">We store your details securely and never sell them.</p>
        <div class="form-alert" data-alert hidden></div>
      </form>
    </div>

    <aside class="form-aside">
      <div class="aside-card">
        <h2>What you get</h2>
        <ul class="check-list">
          <li>Quotes addressed to you, not a generic email</li>
          <li>Price-drop alerts on destinations you like</li>
          <li>First look at new offers</li>
          <li>One planner who knows your file</li>
        </ul>
      </div>
      <div class="aside-card aside-card-cream">
        <h3>Already enquired?</h3>
        <p class="aside-muted">Send us a message and we will find your file instead of asking everything again.</p>
        <a class="btn btn-outline btn-block" href="<?= e(bf_url('contact')) ?>">Contact the team</a>
      </div>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
