<?php
declare(strict_types=1);

function bf_package_card(array $p, string $cta = 'Enquire'): void
{
    $points = bf_highlights($p['highlights'] ?? '');
    $link = bf_url('quote?destination=' . rawurlencode((string) $p['name']) . '&trip=' . rawurlencode($p['type'] ?? 'holiday'));
    ?>
    <article class="pkg-card reveal">
      <div class="pkg-media">
        <img src="<?= e(bf_image($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="640" height="420">
        <?php if (!empty($p['badge'])): ?><span class="pkg-badge"><?= e($p['badge']) ?></span><?php endif; ?>
        <?php if (!empty($p['duration'])): ?><span class="pkg-chip"><?= e($p['duration']) ?></span><?php endif; ?>
      </div>
      <div class="pkg-body">
        <p class="pkg-region"><?= e($p['region'] ?: 'Holiday') ?><?= !empty($p['airline']) ? ' · ' . e($p['airline']) : '' ?></p>
        <h3><?= e($p['name']) ?></h3>
        <?php if (!empty($p['route'])): ?><p class="pkg-route"><?= e($p['route']) ?></p><?php endif; ?>
        <?php if ($points): ?>
          <ul class="pkg-points">
            <?php foreach (array_slice($points, 0, 3) as $point): ?>
              <li><?= e($point) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <div class="pkg-foot">
          <div class="price">
            <span class="price-label">from</span>
            <strong><?= e(bf_money($p['price_from'])) ?></strong>
            <?php if (!empty($p['price_old'])): ?><s><?= e(bf_money($p['price_old'])) ?></s><?php endif; ?>
            <span class="price-note">per person</span>
          </div>
          <a class="btn btn-gold btn-sm" href="<?= e($link) ?>"><?= e($cta) ?></a>
        </div>
      </div>
    </article>
    <?php
}

function bf_offer_card(array $o): void
{
    ?>
    <article class="offer-card reveal">
      <div class="offer-media">
        <img src="<?= e(bf_image($o['image'])) ?>" alt="<?= e($o['title']) ?>" loading="lazy" width="720" height="480">
        <?php if (!empty($o['discount_label'])): ?>
          <span class="offer-flag"><?= e($o['discount_label']) ?></span>
        <?php endif; ?>
      </div>
      <div class="offer-body">
        <h3><?= e($o['title']) ?></h3>
        <?php if (!empty($o['subtitle'])): ?><p class="offer-sub"><?= e($o['subtitle']) ?></p><?php endif; ?>
        <?php if (!empty($o['description'])): ?><p class="offer-desc"><?= e($o['description']) ?></p><?php endif; ?>
        <div class="offer-foot">
          <?php if (!empty($o['valid_until'])): ?>
            <span class="offer-valid">Valid until <?= e(bf_date_human($o['valid_until'])) ?></span>
          <?php else: ?>
            <span class="offer-valid">Limited time</span>
          <?php endif; ?>
          <a class="link-arrow" href="<?= e(bf_url('quote?offer=' . rawurlencode($o['title']))) ?>">
            <?= e($o['cta_label'] ?: 'Enquire now') ?>
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </a>
        </div>
      </div>
    </article>
    <?php
}
