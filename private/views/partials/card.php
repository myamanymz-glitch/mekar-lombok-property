<?php
/** @var array $l */
$href = listing_url($l);
$sold = $l['availability'] === 'sold';
$specs = ml_specs($l);
?>
<article class="card<?= $sold ? ' is-sold' : '' ?>">
  <a class="card-media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($l['cover']): ?>
      <img src="<?= e(thumb_url($l['cover'])) ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="card-noimg"><svg class="brand-mark"><use href="#i-bloom"/></svg></span>
    <?php endif; ?>
    <?php if ($l['availability'] !== 'available'): ?><span class="badges"><span class="badge badge-<?= e($l['availability']) ?>"><?= e(availability_label($l)) ?></span></span><?php endif; ?>
  </a>
  <div class="card-body">
    <p class="card-kicker"><?php if ($l['offer'] === 'lease'): ?><span class="offer"><?= e(label(ml_offers(), 'lease')) ?></span><span class="dot"></span><?php endif; ?><span><?= e(label(ml_types(), $l['type'])) ?></span><?php if ($l['area_name']): ?><span class="dot"></span><span><?= e($l['area_name']) ?></span><?php endif; ?></p>
    <h3 class="card-title"><a href="<?= e($href) ?>"><?= e(L($l, 'title')) ?></a></h3>
    <?php if ($specs): ?>
    <ul class="specs">
      <?php foreach ($specs as [$ic, $txt]): ?><li><svg class="ic"><use href="#i-<?= e($ic) ?>"/></svg><?= e($txt) ?></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <div class="card-foot">
      <div class="price"><?= price_html($l) ?></div>
      <span class="tenure"><?= e(label(ml_tenures(), $l['tenure'])) ?><?= $l['tenure'] === 'leasehold' && $l['lease_years'] ? ' · ' . (int) $l['lease_years'] . ' ' . e(t('yrs')) : '' ?></span>
    </div>
  </div>
</article>
