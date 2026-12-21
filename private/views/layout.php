<?php
/** @var string $content @var array $meta @var string $view */
$lang = ml_lang();
$siteName = setting('site_name', 'Mekar Lombok Property');
$title = !empty($meta['raw_title']) ? $meta['title'] : ($meta['title'] . ' | ' . $siteName);
$desc = $meta['description'] ?? setting_l('meta_desc');
$path = (string) ($GLOBALS['ml_route_path'] ?? '');
$canonical = abs_url(url($path) . (!empty($meta['canonical_query']) ? '?' . $meta['canonical_query'] : ''));
$image = $meta['image'] ?? (setting('hero_image') ? abs_url(thumb_url(setting('hero_image'))) : '');
$hero = !empty($meta['hero']);
$words = explode(' ', $siteName);
$brandMain = count($words) >= 3 ? implode(' ', array_slice($words, 0, -1)) : $siteName;
$brandSub = count($words) >= 3 ? end($words) : '';
$nav = [
    [url('listings', ['kind' => 'property']), t('Properties'), $path === 'listings' && g('kind') === 'property'],
    [url('listings', ['kind' => 'land']), t('Land'), $path === 'listings' && g('kind') === 'land'],
    [url('listings'), t('All listings'), $path === 'listings' && g('kind') === ''],
    [url('areas'), t('Areas'), $path === 'areas'],
    [url('services'), t('Services'), $path === 'services'],
    [url('about'), t('About'), $path === 'about'],
    [url('contact'), t('Contact'), $path === 'contact'],
];
$scriptsOn = setting('scripts_on', '1') === '1' && empty($meta['no_scripts']);
$socials = array_filter(['instagram' => setting('instagram'), 'facebook' => setting('facebook'), 'youtube' => setting('youtube'), 'tiktok' => setting('tiktok')]);
?><!doctype html>
<html lang="<?= e($lang) ?>" data-cur="idr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, follow">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<link rel="alternate" hreflang="en" href="<?= e(abs_url(ml_lang_switch_url('en'))) ?>">
<link rel="alternate" hreflang="id" href="<?= e(abs_url(ml_lang_switch_url('id'))) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e(abs_url(ml_lang_switch_url('en'))) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= $lang === 'id' ? 'id_ID' : 'en_US' ?>">
<?php if ($image): ?><meta property="og:image" content="<?= e($image) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<meta name="theme-color" content="#133B2C">
<link rel="icon" href="<?= e(ml_base()) ?>/favicon.svg" type="image/svg+xml">
<link rel="preload" href="<?= e(ml_base()) ?>/assets/fonts/instrument-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(ml_base()) ?>/assets/fonts/newsreader-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script>try{var c=localStorage.getItem('mlp_cur');if(c==='usd'||c==='idr')document.documentElement.dataset.cur=c}catch(e){}</script>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'RealEstateAgent',
    'name' => $siteName,
    'url' => abs_url(url('', [], 'en')),
    'logo' => abs_url(ml_base() . '/favicon.svg'),
    'image' => $image ?: null,
    'telephone' => wa_number() ? '+' . wa_number() : null,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Lombok', 'addressRegion' => 'Nusa Tenggara Barat', 'addressCountry' => 'ID'],
    'areaServed' => 'Lombok, Indonesia',
    'sameAs' => array_values($socials),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php if ($scriptsOn && setting('code_head') !== ''): ?>
<?= setting('code_head') ?>

<?php endif; ?>
</head>
<body class="page-<?= e($view) ?><?= $hero ? ' has-hero' : '' ?>">
<?php if ($scriptsOn && setting('code_body') !== ''): ?>
<?= setting('code_body') ?>

<?php endif; ?>
<?php include ML_PRIVATE . '/views/partials/icons.php'; ?>
<a class="skip" href="#main"><?= e(t('Skip to content')) ?></a>

<header class="site-header" id="siteHeader">
  <div class="container nav">
    <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e($siteName) ?>">
      <svg class="brand-mark"><use href="#i-bloom"/></svg>
      <span class="brand-text"><span class="brand-main"><?= e($brandMain) ?></span><?php if ($brandSub): ?><span class="brand-sub"><?= e($brandSub) ?></span><?php endif; ?></span>
    </a>
    <nav class="main-nav" id="mainNav" aria-label="<?= e(t('Main')) ?>">
      <?php foreach ($nav as [$href, $label, $active]): ?>
        <a href="<?= e($href) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="nav-mobile-extra">
        <div class="mobile-switches">
          <div class="switch" role="group" aria-label="<?= e(t('Language')) ?>">
            <a href="<?= e(ml_lang_switch_url('en')) ?>" class="<?= $lang === 'en' ? 'on' : '' ?>" hreflang="en">English</a>
            <a href="<?= e(ml_lang_switch_url('id')) ?>" class="<?= $lang === 'id' ? 'on' : '' ?>" hreflang="id">Indonesia</a>
          </div>
          <div class="switch cur-switch" role="group" aria-label="<?= e(t('Currency')) ?>">
            <button type="button" data-cur="idr">IDR</button>
            <button type="button" data-cur="usd">USD</button>
          </div>
        </div>
        <a class="btn btn-wa" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> WhatsApp</a>
      </div>
    </nav>
    <div class="nav-tools">
      <div class="switch lang-switch" role="group" aria-label="<?= e(t('Language')) ?>">
        <a href="<?= e(ml_lang_switch_url('en')) ?>" class="<?= $lang === 'en' ? 'on' : '' ?>" hreflang="en" lang="en">EN</a>
        <a href="<?= e(ml_lang_switch_url('id')) ?>" class="<?= $lang === 'id' ? 'on' : '' ?>" hreflang="id" lang="id">ID</a>
      </div>
      <div class="switch cur-switch head-cur" role="group" aria-label="<?= e(t('Currency')) ?>">
        <button type="button" data-cur="idr">IDR</button>
        <button type="button" data-cur="usd">USD</button>
      </div>
      <a class="btn btn-wa btn-sm nav-wa" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg><span>WhatsApp</span></a>
      <button class="menu-btn" type="button" id="menuBtn" aria-label="<?= e(t('Menu')) ?>" aria-expanded="false" aria-controls="mainNav"><svg class="ic"><use href="#i-menu"/></svg></button>
    </div>
  </div>
</header>

<main id="main">
<?= $content ?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-contact">
      <div class="fc-intro">
        <span class="fc-kicker"><?= e(t('Get in touch')) ?></span>
        <h2><?= e(t('Let’s find your place in Lombok')) ?></h2>
      </div>
      <div class="fc-tiles">
        <a class="fc-tile" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener">
          <span class="fc-ic"><svg class="ic"><use href="#i-wa"/></svg></span>
          <span class="fc-txt"><small>WhatsApp</small><strong><?= e(wa_display()) ?></strong></span>
        </a>
        <?php if (setting('email')): ?>
        <a class="fc-tile" href="mailto:<?= e(setting('email')) ?>">
          <span class="fc-ic"><svg class="ic"><use href="#i-mail"/></svg></span>
          <span class="fc-txt"><small><?= e(t('Email')) ?></small><strong><?= e(setting('email')) ?></strong></span>
        </a>
        <?php endif; ?>
        <?php $mapHref = setting('map_link'); ?>
        <<?= $mapHref ? 'a href="' . e($mapHref) . '" target="_blank" rel="noopener"' : 'div' ?> class="fc-tile">
          <span class="fc-ic"><svg class="ic"><use href="#i-pin"/></svg></span>
          <span class="fc-txt"><small><?= e(t('Office')) ?></small><strong><?= e(setting('address')) ?></strong></span>
        </<?= $mapHref ? 'a' : 'div' ?>>
      </div>
    </div>

    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand brand-light" href="<?= e(url()) ?>" aria-label="<?= e($siteName) ?>">
          <svg class="brand-mark"><use href="#i-bloom"/></svg>
          <span class="brand-text"><span class="brand-main"><?= e($brandMain) ?></span><?php if ($brandSub): ?><span class="brand-sub"><?= e($brandSub) ?></span><?php endif; ?></span>
        </a>
        <p><?= e(t('A property and real estate company in Central Lombok, Indonesia.')) ?></p>
        <?php if (setting_l('hours')): ?><p class="footer-hours"><svg class="ic"><use href="#i-clock"/></svg> <?= e(setting_l('hours')) ?></p><?php endif; ?>
        <?php if ($socials): ?>
        <div class="socials">
          <?php foreach ($socials as $k => $href): ?>
            <a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($k)) ?>"><svg class="ic"><use href="#i-<?= e($k) ?>"/></svg></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <nav class="footer-col" aria-label="<?= e(t('Explore')) ?>">
        <h4><?= e(t('Explore')) ?></h4>
        <ul>
          <?php foreach ($nav as [$href, $label]): ?>
            <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <nav class="footer-col" aria-label="<?= e(t('Property types')) ?>">
        <h4><?= e(t('Property types')) ?></h4>
        <ul>
          <?php foreach (ml_types_plural() as $k => $v): ?>
            <li><a href="<?= e(url('listings', ['type' => $k])) ?>"><?= e(t($v)) ?></a></li>
          <?php endforeach; ?>
          <li><a href="<?= e(url('listings', ['offer' => 'lease'])) ?>"><?= e(t('For Lease')) ?></a></li>
        </ul>
      </nav>
      <nav class="footer-col footer-areas" aria-label="<?= e(t('Popular areas')) ?>">
        <h4><?= e(t('Popular areas')) ?></h4>
        <ul>
          <?php foreach (array_slice(ml_areas(), 0, 6) as $a): ?>
            <li><a href="<?= e(url('listings', ['area' => $a['slug']])) ?>"><?= e($a['name']) ?></a></li>
          <?php endforeach; ?>
          <li class="all"><a href="<?= e(url('areas')) ?>"><?= e(t('All areas')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a></li>
        </ul>
      </nav>
    </div>

    <div class="footer-bottom">
      <span>© <?= date('Y') ?> CV. <?= e($siteName) ?>. <?= e(t('All rights reserved.')) ?></span>
      <span class="fb-note"><?= e(t('Prices in USD are approximate, based on 1 USD = :rate IDR.', [':rate' => num_fmt(usd_rate())])) ?></span>
      <a class="to-top" href="#main"><?= e(t('Back to top')) ?> <svg class="ic"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</footer>

<a class="wa-float" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener" aria-label="<?= e(t('Chat on WhatsApp')) ?>">
  <svg class="ic"><use href="#i-wa"/></svg>
</a>

<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php if ($scriptsOn && setting('code_footer') !== ''): ?>
<?= setting('code_footer') ?>

<?php endif; ?>
</body>
</html>
