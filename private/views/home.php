<?php
/** @var array $featured @var array $land @var array $latest @var array $counts @var array $typeCovers @var array $areas @var string $whyImg @var string $ctaImg */
$hero = setting('hero_image');
$total = array_sum($counts);
$siteName = setting('site_name');
$tiles = array_filter(ml_types_plural(), fn($k) => !empty($counts[$k]), ARRAY_FILTER_USE_KEY);
$typeNotes = [
    'villa' => t('Private pool villas, from cliff-top to beachfront'),
    'house' => t('Family homes and long-stay houses'),
    'apartment' => t('Apartments and serviced residences'),
    'commercial' => t('Resorts, guesthouses and business property'),
    'land' => t('Beachfront, hillside and investment plots'),
];
?>
<section class="hero">
  <div class="hero-bg"<?= $hero ? ' style="background-image:url(\'' . e(upload_url($hero)) . '\')"' : '' ?>></div>
  <div class="hero-shade"></div>
  <div class="container hero-inner">
    <div class="hero-copy">
      <?php $heroWords = preg_split('/\s+/', trim(setting_l('hero_title'))) ?: []; ?>
      <h1 class="hero-title" aria-label="<?= e(setting_l('hero_title')) ?>"><?php foreach ($heroWords as $i => $w): ?><span class="hw" aria-hidden="true"><span style="--i:<?= $i ?>"><?= e($w) ?></span></span> <?php endforeach; ?></h1>
      <p class="hero-sub hero-in" style="--d:<?= count($heroWords) * 90 + 250 ?>ms"><?= e(setting_l('hero_sub')) ?></p>
    </div>

    <form class="search-card hero-in" style="--d:<?= count($heroWords) * 90 + 450 ?>ms" action="<?= e(url('listings')) ?>" method="get" role="search">
      <?php $kindN = ['' => ml_search([], 1, 1)['total'], 'property' => ml_search(['kind' => 'property'], 1, 1)['total'], 'land' => ml_search(['kind' => 'land'], 1, 1)['total']]; ?>
      <div class="seg" role="radiogroup" aria-label="<?= e(t('Looking for')) ?>">
        <?php foreach (['' => t('All'), 'property' => t('Properties'), 'land' => t('Land')] as $kv => $kl): ?>
        <label><input type="radio" name="kind" value="<?= e($kv) ?>"<?= $kv === '' ? ' checked' : '' ?>><span><?= e($kl) ?><?php if ((int) $kindN[$kv] > 0): ?><em><?= (int) $kindN[$kv] ?></em><?php endif; ?></span></label>
        <?php endforeach; ?>
      </div>
      <div class="search-fields">
        <label class="field field-q">
          <svg class="ic" aria-hidden="true"><use href="#i-search"/></svg>
          <span><?= e(t('Search')) ?></span>
          <input type="search" name="q" placeholder="<?= e(t('Area, villa name or listing code')) ?>" autocomplete="off" enterkeyhint="search">
        </label>
        <label class="field">
          <span><?= e(t('Area')) ?></span>
          <select name="area">
            <option value=""><?= e(t('All of Lombok')) ?></option>
            <?php foreach (ml_areas() as $a): ?><option value="<?= e($a['slug']) ?>"><?= e($a['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span><?= e(t('Budget')) ?></span>
          <?= ml_view('partials/price_options', ['name' => 'max', 'selected' => '', 'placeholder' => t('Any price')]) ?>
        </label>
        <?php $nAll = (int) $kindN['']; ?>
        <button class="btn btn-search" type="submit" data-count-url="<?= e(url('count.json')) ?>" data-one="<?= e(t('Show 1 listing')) ?>" data-many="<?= e(t('Show :n listings')) ?>" data-none="<?= e(t('No matches yet')) ?>">
          <span class="bs-label"><?= e($nAll === 0 ? t('Search') : ($nAll === 1 ? t('Show 1 listing') : t('Show :n listings', [':n' => $nAll]))) ?></span>
          <svg class="ic" aria-hidden="true"><use href="#i-arrow"/></svg>
        </button>
      </div>
    </form>

  </div>
</section>

<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="sh-main">
        <h2><?= e(t('Featured listings')) ?></h2>
      </div>
      <div class="sh-side">
        <p><?= e(t('A selection of villas, homes and land we know well and would recommend to a friend.')) ?></p>
        <a class="link-arrow" href="<?= e(url('listings')) ?>"><?= e(t('View all listings')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
    <div class="grid cards">
      <?php foreach ($featured as $l) echo ml_view('partials/card', ['l' => $l]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($tiles): ?>
<section class="section section-tint">
  <div class="container">
    <div class="section-head">
      <div class="sh-main">
        <h2><?= e(t('What are you looking for?')) ?></h2>
      </div>
      <div class="sh-side">
        <p><?= e(t('Start with the kind of place you have in mind. Every category is checked and kept up to date.')) ?></p>
      </div>
    </div>
    <div class="type-list">
      <?php foreach ($tiles as $k => $v): ?>
        <a class="type-item reveal" href="<?= e(url('listings', ['type' => $k])) ?>">
          <span class="type-img"><?php if ($typeCovers[$k]): ?><img src="<?= e(thumb_url($typeCovers[$k])) ?>" alt="" loading="lazy"><?php endif; ?></span>
          <span class="type-name"><strong><?= e(t($v)) ?></strong><span><?= e(n_listings((int) $counts[$k])) ?></span></span>
          <?php if (!empty($typeNotes[$k])): ?><small><?= e($typeNotes[$k]) ?></small><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($areas): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="sh-main">
        <h2><?= e(t('Lombok, area by area')) ?></h2>
      </div>
      <div class="sh-side">
        <p><?= e(t('Each part of Lombok has its own character, from surf bays in the south to calm sunsets in the west.')) ?></p>
        <div class="sh-tools">
          <a class="link-arrow" href="<?= e(url('areas')) ?>"><?= e(t('All areas')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
          <div class="scroller-nav">
            <button type="button" class="round-btn" data-scroll="#areaRail" data-dir="-1" aria-label="<?= e(t('Previous')) ?>"><svg class="ic"><use href="#i-left"/></svg></button>
            <button type="button" class="round-btn" data-scroll="#areaRail" data-dir="1" aria-label="<?= e(t('Next')) ?>"><svg class="ic"><use href="#i-right"/></svg></button>
          </div>
        </div>
      </div>
    </div>
    <div class="rail" id="areaRail">
      <?php foreach ($areas as $a): ?>
        <a class="area-card" href="<?= e(url('listings', ['area' => $a['slug']])) ?>">
          <span class="area-img">
            <?php if ($img = area_img($a)): ?><img src="<?= e($img) ?>" alt="<?= e($a['name']) ?>" loading="lazy"><?php endif; ?>
          </span>
          <span class="area-body">
            <small><?= e(t($a['region'])) ?></small>
            <strong><?= e($a['name']) ?></strong>
            <span class="area-count"><?= e(area_count((int) $a['cnt'])) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section-sea">
  <div class="container land-split<?= $land ? '' : ' is-solo' ?>">
    <div class="land-guide reveal">
      <h2><?= e(t('Buy land with clarity')) ?></h2>
      <p class="lead"><?= e(t('Land is the heart of the Lombok market. Every plot we list shows its size, certificate and zoning up front, so you can compare with confidence.')) ?></p>
      <dl class="guide-list">
        <div><dt>1 are = 100 m²</dt><dd><?= e(t('Land in Lombok is measured and priced per are. 1 hectare = 100 are.')) ?></dd></div>
        <div><dt><?= e(t('Freehold & leasehold')) ?></dt><dd><?= e(t('Freehold (SHM) can only be held by Indonesian citizens. Companies hold HGB, and foreign buyers usually choose a long leasehold or set up a PT PMA.')) ?></dd></div>
        <div><dt><?= e(t('Zoning colours')) ?></dt><dd><?= e(t('Pink = tourism, yellow = residential, green = agricultural. Zoning decides what you are allowed to build.')) ?></dd></div>
      </dl>
      <a class="btn btn-light" href="<?= e(url('listings', ['kind' => 'land'])) ?>"><?= e(t('See all land')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
    <?php if ($land): ?>
    <div class="land-list">
      <p class="land-list-head"><span><?= e(t('Latest land')) ?></span><a href="<?= e(url('listings', ['kind' => 'land'])) ?>"><?= e(n_listings((int) ($counts['land'] ?? 0))) ?> <svg class="ic"><use href="#i-arrow"/></svg></a></p>
      <?php foreach ($land as $l): ?>
        <a class="mini-card reveal" href="<?= e(listing_url($l)) ?>">
          <span class="mini-img"><?php if ($l['cover']): ?><img src="<?= e(thumb_url($l['cover'])) ?>" alt="" loading="lazy"><?php endif; ?></span>
          <span class="mini-body">
            <small><svg class="ic"><use href="#i-pin"/></svg><?= e($l['area_name']) ?> · <?= e(fmt_land((float) $l['land_m2'])) ?></small>
            <strong><?= e(L($l, 'title')) ?></strong>
            <span class="price"><?= price_html($l) ?></span>
          </span>
          <svg class="ic mini-arrow"><use href="#i-arrow"/></svg>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($latest): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div class="sh-main">
        <h2><?= e(t('New villas & houses')) ?></h2>
      </div>
      <div class="sh-side">
        <p><?= e(t('The newest homes on our books, added as soon as they are checked.')) ?></p>
        <a class="link-arrow" href="<?= e(url('listings', ['kind' => 'property'])) ?>"><?= e(t('All properties')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
    <div class="grid cards">
      <?php foreach ($latest as $l) echo ml_view('partials/card', ['l' => $l]); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section-tint">
  <div class="container why-split">
    <div class="why-media reveal">
      <?php if ($whyImg): ?><img src="<?= e(upload_url($whyImg)) ?>" alt="" loading="lazy"><?php endif; ?>
    </div>
    <div class="why-content">
      <h2><?= e(t('What we do')) ?></h2>
      <p class="lead"><?= e(t('From the first search to signing at the notary, we handle the whole transaction with local knowledge and nothing hidden.')) ?></p>
      <ul class="service-names">
        <?php foreach (ml_services() as [$name]): ?><li><?= e(t($name)) ?></li><?php endforeach; ?>
      </ul>
      <a class="link-arrow" href="<?= e(url('services')) ?>"><?= e(t('All services')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>

<section class="cta-section">
  <div class="container">
    <div class="cta-card reveal">
      <?php if ($ctaImg): ?><img class="cta-bg" src="<?= e(upload_url($ctaImg)) ?>" alt="" loading="lazy"><?php endif; ?>
      <span class="cta-shade"></span>
      <div class="cta-content">
        <h2><?= e(t('Selling a villa or a piece of land?')) ?></h2>
        <p><?= e(t('List it with us. We photograph it, present it in two languages and bring you serious buyers.')) ?></p>
        <div class="cta-actions">
          <a class="btn btn-wa btn-lg" href="<?= e(wa_link(t('Hello :site, I would like to list my property / land with you.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Talk to us on WhatsApp')) ?></a>
          <a class="btn btn-outline-light btn-lg" href="<?= e(url('contact')) ?>"><?= e(t('Contact details')) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>
