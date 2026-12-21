<?php
/** @var array $l @var array $photos @var array $similar @var bool $isAdmin */
$title = L($l, 'title');
$siteName = setting('site_name');
$pageUrl = abs_url(listing_url($l));
$isLand = $l['type'] === 'land';
$sold = $l['availability'] === 'sold';
$feats = array_values(array_filter(explode(',', (string) $l['features']), fn($f) => isset(ml_features()[$f])));
$waAsk = wa_link(t('Hello :site, I am interested in ":title" (Ref :ref). :url', [':site' => $siteName, ':title' => $title, ':ref' => $l['ref'], ':url' => $pageUrl]));
$waVisit = wa_link(t('Hello :site, I would like to schedule a viewing of ":title" (Ref :ref). :url', [':site' => $siteName, ':title' => $title, ':ref' => $l['ref'], ':url' => $pageUrl]));
$shown = array_slice($photos, 0, 5);
$tenureTxt = label(ml_tenures(), $l['tenure']) . ($l['tenure'] === 'leasehold' && $l['lease_years'] ? ' · ' . (int) $l['lease_years'] . ' ' . t('years') : '');
$land = (float) $l['land_m2'];

// Headline numbers (stat strip)
$stats = [];
if (!$isLand && (int) $l['bedrooms'] > 0) $stats[] = ['bed', (string) (int) $l['bedrooms'], t('Bedrooms')];
if (!$isLand && (int) $l['bathrooms'] > 0) $stats[] = ['bath', (string) (int) $l['bathrooms'], t('Bathrooms')];
if (!$isLand && (float) $l['building_m2'] > 0) $stats[] = ['home', fmt_m2((float) $l['building_m2']), t('Building size')];
if ($land > 0) $stats[] = ['land', fmt_land($land), t('Land size')];
if ($isLand && $l['zoning']) $stats[] = ['map', label(ml_zonings(), $l['zoning']), t('Zoning')];
$stats[] = ['key', $tenureTxt, t('Ownership')];

// Full fact table
$facts = [
    [t('Reference'), $l['ref']],
    [t('Type'), label(ml_types(), $l['type'])],
    [t('Offer'), label(ml_offers(), $l['offer'])],
    [t('Status'), availability_label($l)],
    [t('Ownership'), $tenureTxt],
];
if ($l['certificate']) $facts[] = [t('Certificate'), label(ml_certificates(), $l['certificate'])];
if ($l['zoning']) $facts[] = [t('Zoning'), label(ml_zonings(), $l['zoning'])];
if ($land > 0) $facts[] = [t('Land size'), fmt_land($land) . ' · ' . fmt_m2($land)];
if (!$isLand && (float) $l['building_m2'] > 0) $facts[] = [t('Building size'), fmt_m2((float) $l['building_m2'])];
if (!$isLand && (int) $l['bedrooms'] > 0) $facts[] = [t('Bedrooms'), (string) (int) $l['bedrooms']];
if (!$isLand && (int) $l['bathrooms'] > 0) $facts[] = [t('Bathrooms'), (string) (int) $l['bathrooms']];
if (!$isLand && (int) $l['year_built'] > 0) $facts[] = [t('Year built'), (string) (int) $l['year_built']];
if ($l['area_name']) $facts[] = [t('Area'), $l['area_name']];

// Public map: coordinates rounded to ~1 km, as the page promises ("approximate area").
// The exact point stays in the admin and is shared on request.
$mapQ = ($l['lat'] !== null && $l['lng'] !== null) ? round((float) $l['lat'], 2) . ',' . round((float) $l['lng'], 2) : trim($l['address'] . ' ' . ($l['area_name'] ?? '') . ' Lombok');
$perAre = $l['price_unit'] === 'per_are' && $land > 0 && (int) $l['price'] > 0;
$areaIntro = L(['intro_en' => $l['area_intro_en'] ?? '', 'intro_id' => $l['area_intro_id'] ?? ''], 'intro');
$priceNote = '';
if ($perAre) {
    $priceNote = e(t('Total for :size', [':size' => fmt_land($land)])) . ' <strong>' . money_html((int) $l['price_total']) . '</strong>';
} elseif ($l['price_unit'] === 'per_year' && $l['lease_years']) {
    $priceNote = e(t('Minimum :n years', [':n' => (int) $l['lease_years']])) . ' · ' . e(t('Total')) . ' <strong>' . money_html((int) $l['price_total']) . '</strong>';
} elseif ((int) $l['price'] > 0) {
    $priceNote = '<span class="p-idr">' . e(fmt_idr_full((int) $l['price'])) . '</span><span class="p-usd">' . e(t('Approx. — paid in IDR')) . '</span>';
}
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'RealEstateListing',
    'name' => $title,
    'url' => $pageUrl,
    'description' => excerpt(L($l, 'desc'), 300),
    'image' => array_map(fn($p) => abs_url(upload_url($p['file'])), array_slice($photos, 0, 6)),
    'datePosted' => substr((string) $l['created_at'], 0, 10),
    'offers' => (int) $l['price'] > 0 ? [
        '@type' => 'Offer',
        'price' => (int) $l['price_total'],
        'priceCurrency' => 'IDR',
        'availability' => $sold ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
    ] : null,
];
?>
<?php if ($isAdmin): ?>
<div class="admin-strip"><div class="container">
  <span><?= (int) $l['published'] ? '● ' . e(t('Published')) : '○ Draft (only you can see this page)' ?> · <?= (int) $l['views'] ?> views</span>
  <a href="<?= e(admin_url('listings/' . $l['id'])) ?>">Edit this listing →</a>
</div></div>
<?php endif; ?>

<section class="lt-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span>
      <a href="<?= e(url('listings', ['kind' => $isLand ? 'land' : 'property'])) ?>"><?= e($isLand ? t('Land') : t('Properties')) ?></a><span class="sep">/</span>
      <?php if ($l['area_slug']): ?><a href="<?= e(url('listings', ['area' => $l['area_slug']])) ?>"><?= e($l['area_name']) ?></a><span class="sep">/</span><?php endif; ?>
      <span aria-current="page"><?= e($l['ref']) ?></span>
    </nav>

    <div class="lt-titlebar">
      <div class="lt-titles">
        <div class="listing-badges">
          <span class="badge badge-<?= e($l['offer']) ?>"><?= e(label(ml_offers(), $l['offer'])) ?></span>
          <?php if ($l['availability'] !== 'available'): ?><span class="badge badge-<?= e($l['availability']) ?>"><?= e(availability_label($l)) ?></span><?php endif; ?>
          <span class="kicker"><?= e(label(ml_types(), $l['type'])) ?></span>
        </div>
        <h1 class="listing-title"><?= e($title) ?></h1>
        <p class="listing-loc"><svg class="ic"><use href="#i-pin"/></svg><span><?= e(trim(($l['area_name'] ? $l['area_name'] . ', ' : '') . 'Lombok')) ?><?php if ($l['address']): ?><span class="muted"> — <?= e($l['address']) ?></span><?php endif; ?></span></p>
      </div>
      <div class="lt-price">
        <span class="label"><?= e($l['offer'] === 'lease' ? t('Lease price') : t('Asking price')) ?></span>
        <div class="price price-xl"><?= price_html($l) ?></div>
        <?php if ($priceNote): ?><p class="price-note"><?= $priceNote ?></p><?php endif; ?>
      </div>
    </div>

    <div class="gallery gallery-<?= max(1, min(count($shown), 5)) ?>">
      <?php if (!$shown): ?>
        <div class="g-item g-empty"><svg class="brand-mark"><use href="#i-bloom"/></svg></div>
      <?php endif; ?>
      <?php foreach ($shown as $i => $ph): ?>
        <button type="button" class="g-item" data-open="<?= $i ?>" aria-label="<?= e(t('Open photo :n', [':n' => $i + 1])) ?>">
          <img src="<?= e($i === 0 ? upload_url($ph['file']) : thumb_url($ph['file'])) ?>" alt="<?= e($title) ?>"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
        </button>
      <?php endforeach; ?>
      <?php if (count($photos) > 1): ?>
        <button type="button" class="g-all" data-open="0"><svg class="ic"><use href="#i-photos"/></svg> <?= e(t('View all :n photos', [':n' => count($photos)])) ?></button>
      <?php endif; ?>
      <?php if ($sold): ?><span class="sold-ribbon"><?= e(availability_label($l)) ?></span><?php endif; ?>
    </div>
    <script type="application/json" id="galleryData"><?= json_encode(array_map(fn($p) => upload_url($p['file']), $photos), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

    <ul class="lt-stats">
      <?php foreach ($stats as [$ic, $val, $lbl]): ?>
        <li><svg class="ic"><use href="#i-<?= e($ic) ?>"/></svg><span><strong><?= e($val) ?></strong><small><?= e($lbl) ?></small></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="lt-body">
  <div class="container listing-layout">
    <article class="listing-main">
      <div class="block">
        <h2><?= e(t('Overview')) ?></h2>
        <?php if (L($l, 'summary')): ?><p class="listing-summary"><?= e(L($l, 'summary')) ?></p><?php endif; ?>
        <div class="prose"><?= paragraphs(L($l, 'desc')) ?></div>
      </div>

      <div class="block">
        <h2><?= e(t('Key facts')) ?></h2>
        <dl class="facts">
          <?php foreach ($facts as [$k, $v]): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
        </dl>
      </div>

      <?php if ($feats): ?>
      <div class="block">
        <h2><?= e(t('Features')) ?></h2>
        <ul class="features">
          <?php foreach ($feats as $ft): ?><li><svg class="ic"><use href="#i-check"/></svg><?= e(label(ml_features(), $ft)) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="block">
        <h2><?= e(t('Location')) ?></h2>
        <?php if ($l['area_name'] && $areaIntro): ?><p class="area-note"><strong><?= e($l['area_name']) ?></strong> — <?= e($areaIntro) ?></p><?php endif; ?>
        <div class="map" data-map="<?= e('https://maps.google.com/maps?q=' . rawurlencode($mapQ) . '&z=13&output=embed') ?>">
          <div class="map-inner">
            <svg class="ic map-pin"><use href="#i-pin"/></svg>
            <button type="button" class="btn btn-light map-load"><svg class="ic"><use href="#i-map"/></svg> <?= e(t('Show map')) ?></button>
          </div>
        </div>
        <p class="small muted"><?= e(t('The map shows the approximate area. We share the exact location on request.')) ?></p>
      </div>
    </article>

    <aside class="listing-side">
      <div class="contact-card">
        <div class="cc-agent">
          <span class="cc-logo"><svg class="brand-mark"><use href="#i-bloom"/></svg></span>
          <span><strong><?= e($siteName) ?></strong><small><span class="online"></span><?= e(t('Usually replies within the hour')) ?></small></span>
        </div>
        <div class="cc-price">
          <span class="label"><?= e($l['offer'] === 'lease' ? t('Lease price') : t('Asking price')) ?></span>
          <div class="price"><?= price_html($l) ?></div>
        </div>
        <?php if (!$sold): ?>
          <a class="btn btn-wa btn-block btn-lg" href="<?= e($waAsk) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Ask on WhatsApp')) ?></a>
          <a class="btn btn-ghost btn-block" href="<?= e($waVisit) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-calendar"/></svg> <?= e(t('Schedule a viewing')) ?></a>
        <?php else: ?>
          <a class="btn btn-wa btn-block btn-lg" href="<?= e(wa_link(t('Hello :site, I saw ":title" is sold. Do you have something similar?', [':site' => $siteName, ':title' => $title]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Find me something similar')) ?></a>
        <?php endif; ?>
        <ul class="cc-meta">
          <li><span><?= e(t('Reference')) ?></span><strong><?= e($l['ref']) ?></strong></li>
          <li><span><?= e(t('Status')) ?></span><strong class="status-<?= e($l['availability']) ?>"><?= e(availability_label($l)) ?></strong></li>
          <li><span><?= e(t('Listed')) ?></span><strong><?= e(date('j M Y', strtotime((string) $l['created_at']))) ?></strong></li>
        </ul>
        <div class="share">
          <span><?= e(t('Share')) ?></span>
          <a href="<?= e('https://wa.me/?text=' . rawurlencode($title . ' ' . $pageUrl)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg class="ic"><use href="#i-wa"/></svg></a>
          <a href="<?= e('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($pageUrl)) ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg class="ic"><use href="#i-facebook"/></svg></a>
          <button type="button" data-copy="<?= e($pageUrl) ?>" data-copied="<?= e(t('Link copied')) ?>" aria-label="<?= e(t('Copy link')) ?>"><svg class="ic"><use href="#i-link"/></svg></button>
        </div>
      </div>
      <p class="side-note"><svg class="ic"><use href="#i-shield"/></svg><span><?= e(t('We check the certificate, zoning and access of every property before it goes online.')) ?></span></p>
    </aside>
  </div>
</section>

<?php if ($similar): ?>
<section class="section section-tint">
  <div class="container">
    <div class="section-head">
      <div><h2><?= e(t('Similar listings')) ?></h2></div>
      <a class="link-arrow" href="<?= e(url('listings', ['kind' => $isLand ? 'land' : 'property'])) ?>"><?= e(t('View all')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
    <div class="grid cards">
      <?php foreach ($similar as $s) echo ml_view('partials/card', ['l' => $s]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mobile-bar">
  <div><span class="label"><?= e($l['offer'] === 'lease' ? t('Lease price') : t('Asking price')) ?></span><div class="price"><?= price_html($l) ?></div></div>
  <a class="btn btn-wa" href="<?= e($sold ? wa_link() : $waAsk) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> WhatsApp</a>
</div>

<div class="lightbox" id="lightbox" hidden role="dialog" aria-modal="true" aria-label="<?= e(t('Photos')) ?>">
  <button type="button" class="lb-close" aria-label="<?= e(t('Close')) ?>"><svg class="ic"><use href="#i-close"/></svg></button>
  <button type="button" class="lb-prev" aria-label="<?= e(t('Previous')) ?>"><svg class="ic"><use href="#i-left"/></svg></button>
  <figure><img alt="<?= e($title) ?>"><figcaption></figcaption></figure>
  <button type="button" class="lb-next" aria-label="<?= e(t('Next')) ?>"><svg class="ic"><use href="#i-right"/></svg></button>
</div>

<script type="application/ld+json"><?= json_encode(array_filter($jsonLd), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
