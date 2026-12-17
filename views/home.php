<?php
$current = 'home';
$pageTitle = bf_setting('site_name') . ' — ' . bf_setting('tagline', 'Fly. Sail. Explore.');
$pageDescription = bf_setting('hero_subtitle');
$featured = DB::all("SELECT * FROM packages WHERE type = 'holiday' AND active = 1 ORDER BY featured DESC, sort_order ASC LIMIT 6");
$offers = DB::all('SELECT * FROM offers WHERE active = 1 ORDER BY sort_order ASC, id DESC LIMIT 3');
$gallery = DB::all('SELECT * FROM gallery WHERE active = 1 ORDER BY sort_order ASC LIMIT 8');
$destinations = DB::all("SELECT name FROM packages WHERE active = 1 AND type IN ('holiday','cruise') GROUP BY name ORDER BY name");
$heroImage = bf_setting('hero_image', 'assets/img/bali.jpg');
$leadCount = (int) DB::value('SELECT COUNT(*) FROM leads');
$happyTravellers = max(1200, (int) (round(($leadCount + 1200) / 100) * 100));

require __DIR__ . '/../partials/header.php';
?>

<section class="hero">
  <div class="hero-media">
    <img src="<?= e(bf_image($heroImage)) ?>" alt="Travel with BrightFly" fetchpriority="high">
  </div>
  <div class="hero-veil"></div>
  <div class="hero-sun" aria-hidden="true"></div>

  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow reveal"><?= e(bf_setting('tagline', 'Fly. Sail. Explore.')) ?></p>
      <h1 class="reveal" data-delay="1"><?= e(bf_setting('hero_title', 'Your Journey Starts Here')) ?></h1>
      <p class="hero-sub reveal" data-delay="2"><?= e(bf_setting('hero_subtitle')) ?></p>

      <div class="hero-actions reveal" data-delay="3">
        <a class="btn btn-gold btn-lg" href="<?= e(bf_url('packages')) ?>">Explore packages</a>
        <a class="btn btn-glass btn-lg" href="<?= e(bf_url('offers')) ?>">
          <span class="pulse-dot"></span> See current offers
        </a>
      </div>

      <dl class="hero-stats reveal" data-delay="4">
        <div><dt><?= max(8, (int) date('Y') - 2017) ?>+</dt><dd>Years planning</dd></div>
        <div><dt><?= number_format($happyTravellers) ?>+</dt><dd>Happy travellers</dd></div>
        <div><dt>30+</dt><dd>Destinations</dd></div>
        <div><dt>4.9<span class="star">★</span></dt><dd>Traveller rating</dd></div>
      </dl>
    </div>

    <form class="hero-search reveal" data-delay="3" action="<?= e(bf_url('quote')) ?>" method="get" role="search" aria-label="Find your trip">
      <h2>Find your trip</h2>
      <label class="field">
        <span>Where to?</span>
        <select name="destination">
          <option value="">Anywhere that inspires you</option>
          <?php foreach ($destinations as $d): ?>
            <option value="<?= e($d['name']) ?>"><?= e($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">
        <span>Trip type</span>
        <select name="trip">
          <option value="holiday">Holiday package</option>
          <option value="cruise">Cruise</option>
          <option value="flight">Flight only</option>
        </select>
      </label>
      <label class="field">
        <span>When?</span>
        <input type="date" name="date" min="<?= e(bf_today()) ?>">
      </label>
      <button class="btn btn-gold btn-block" type="submit">
        Check availability
        <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
      <p class="hero-search-note">No booking fees. A real person replies within 24 hours.</p>
    </form>
  </div>

  <div class="hero-wave" aria-hidden="true">
    <svg viewBox="0 0 1440 120" preserveAspectRatio="none"><path d="M0,64 C260,120 480,0 740,40 C980,76 1200,118 1440,54 L1440,120 L0,120 Z" fill="#FBF6EC"/></svg>
  </div>
</section>

<?php if ($offers): ?>
<div class="ticker" aria-label="Current offers">
  <div class="ticker-track">
    <?php for ($i = 0; $i < 2; $i++): ?>
      <?php foreach ($offers as $o): ?>
        <a class="ticker-item" href="<?= e(bf_url('offers')) ?>">
          <span class="ticker-dot"></span>
          <strong><?= e($o['discount_label'] ?: 'Offer') ?></strong>
          <?= e($o['title']) ?>
        </a>
      <?php endforeach; ?>
      <span class="ticker-item"><span class="ticker-dot"></span><strong>No booking fees</strong>Talk to a real travel planner</span>
    <?php endfor; ?>
  </div>
</div>
<?php endif; ?>

<section class="section" id="packages">
  <div class="container">
    <header class="section-head">
      <div>
        <p class="eyebrow">Holiday packages</p>
        <h2>Flights, hotels and tours <em>in one easy plan</em></h2>
      </div>
      <a class="link-arrow" href="<?= e(bf_url('packages')) ?>">View all packages
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
    </header>

    <div class="pkg-grid">
      <?php foreach ($featured as $p): ?>
        <?php bf_package_card($p); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-sky">
  <div class="container">
    <header class="section-head section-head-center">
      <p class="eyebrow">Travel made easy</p>
      <h2>Clear choices. Helpful people.<br><em>A better way to plan your next trip.</em></h2>
    </header>

    <div class="feature-grid">
      <article class="feature-card reveal">
        <span class="feature-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 3v18M3 12h18" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" opacity=".25"/><circle cx="12" cy="12" r="7.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M8.6 12.4l2.2 2.2 4.6-4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <h3>Best price, checked by a human</h3>
        <p>We compare fares and resorts for your dates, then tell you the honest best option.</p>
      </article>
      <article class="feature-card reveal" data-delay="1">
        <span class="feature-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 6.5h16v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-11Z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4 9h16M8.5 13.5h7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        </span>
        <h3>One plan, everything included</h3>
        <p>Flights, hotels, transfers and tours together — no surprises at the airport.</p>
      </article>
      <article class="feature-card reveal" data-delay="2">
        <span class="feature-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 21s7-4.6 7-10a7 7 0 1 0-14 0c0 5.4 7 10 7 10Z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="11" r="2.6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        </span>
        <h3>Australian team, local hours</h3>
        <p>Based in New South Wales. Call, email or WhatsApp — someone you can actually reach.</p>
      </article>
      <article class="feature-card reveal" data-delay="3">
        <span class="feature-icon">
          <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.9-5.2 2.9 1-5.9L3.5 9.7l5.9-.8L12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
        </span>
        <h3>No pressure to book</h3>
        <p>Ask for a quote, take your time, and book only when it feels right for you.</p>
      </article>
    </div>
  </div>
</section>

<section class="section cruise-feature">
  <div class="container cruise-inner">
    <div class="cruise-media reveal">
      <img src="<?= e(bf_image('assets/img/cruise.jpg')) ?>" alt="Cruise sailing from Australia" loading="lazy">
      <div class="cruise-price-card">
        <span>From</span>
        <strong><?= e(bf_money(649)) ?></strong>
        <span>3-night getaway</span>
      </div>
    </div>
    <div class="cruise-copy">
      <p class="eyebrow">Set sail from Australia</p>
      <h2>Book your cruise at up to <em>30% off</em></h2>
      <p>Sail from Sydney, Brisbane, Melbourne or Singapore. We check cabin availability across cruise lines and pass on the best fare for your dates.</p>
      <ul class="check-list">
        <li>Return sailings from Australian ports</li>
        <li>Family cabins and balcony upgrades</li>
        <li>Drinks and dining packages explained clearly</li>
      </ul>
      <div class="hero-actions">
        <a class="btn btn-gold" href="<?= e(bf_url('cruises')) ?>">Browse cruises</a>
        <a class="btn btn-outline" href="<?= e(bf_url('quote?trip=cruise')) ?>">Ask for a price</a>
      </div>
    </div>
  </div>
</section>

<?php if ($offers): ?>
<section class="section section-cream" id="offers">
  <div class="container">
    <header class="section-head">
      <div>
        <p class="eyebrow">Current offers</p>
        <h2>Save more when you <em>plan with us</em></h2>
      </div>
      <a class="link-arrow" href="<?= e(bf_url('offers')) ?>">All offers
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
    </header>
    <div class="offer-grid">
      <?php foreach ($offers as $o): ?>
        <?php bf_offer_card($o); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <header class="section-head section-head-center">
      <p class="eyebrow">How it works</p>
      <h2>A simple <em>three-step</em> plan</h2>
    </header>
    <ol class="steps">
      <li class="reveal">
        <span class="step-num">01</span>
        <h3>Tell us about your trip</h3>
        <p>Destination, dates and how many people. Two minutes is enough.</p>
      </li>
      <li class="reveal" data-delay="1">
        <span class="step-num">02</span>
        <h3>We check the best options</h3>
        <p>A real planner compares fares, resorts and cabin prices for your dates.</p>
      </li>
      <li class="reveal" data-delay="2">
        <span class="step-num">03</span>
        <h3>You book when ready</h3>
        <p>Clear pricing in writing. No pressure, no hidden booking fees.</p>
      </li>
    </ol>
  </div>
</section>

<?php if ($gallery): ?>
<section class="gallery-band">
  <div class="container">
    <header class="section-head">
      <div>
        <p class="eyebrow">Postcards</p>
        <h2>Places our travellers <em>keep returning to</em></h2>
      </div>
    </header>
    <div class="gallery-grid">
      <?php foreach ($gallery as $i => $g): ?>
        <figure class="gallery-item<?= $i === 0 ? ' gallery-item-wide' : '' ?> reveal">
          <img src="<?= e(bf_image($g['image'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
          <figcaption><?= e($g['title']) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section testimonials">
  <div class="container">
    <header class="section-head section-head-center">
      <p class="eyebrow">Traveller stories</p>
      <h2>Kind words from <em>our travellers</em></h2>
    </header>
    <div class="quote-grid">
      <blockquote class="reveal">
        <p>“They found us a Fiji package $600 cheaper than the first quote we got online. Everything was organised before we even asked.”</p>
        <footer><strong>Priya &amp; Daniel</strong><span>Fiji · 7 nights</span></footer>
      </blockquote>
      <blockquote class="reveal" data-delay="1">
        <p>“First cruise for our family. They explained the cabin types in plain English and we ended up with a balcony for the price of an inside cabin.”</p>
        <footer><strong>The Whitmore family</strong><span>South Pacific cruise</span></footer>
      </blockquote>
      <blockquote class="reveal" data-delay="2">
        <p>“Called on a Tuesday, had flights and hotel in Bali confirmed by Thursday. Real people, quick answers, no call centre runaround.”</p>
        <footer><strong>Michael R.</strong><span>Bali · 8 nights</span></footer>
      </blockquote>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
