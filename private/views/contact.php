<?php $siteName = setting('site_name'); ?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span><span><?= e(t('Contact')) ?></span></nav>
    <h1><?= e(t('Let’s talk on WhatsApp')) ?></h1>
    <p class="lead"><?= e(t('The fastest way to reach us. Send a message in English or Indonesian, with a listing reference if you have one.')) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container contact-grid">
    <div class="contact-card">
      <span class="why-ic why-ic-lg"><svg class="ic"><use href="#i-wa"/></svg></span>
      <h2><?= e(wa_display()) ?></h2>
      <p class="muted"><?= e(setting_l('hours')) ?></p>
      <div class="contact-actions">
        <a class="btn btn-wa btn-lg btn-block" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('I am looking to buy')) ?></a>
        <a class="btn btn-ghost btn-lg btn-block" href="<?= e(wa_link(t('Hello :site, I would like to list my property / land with you.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-home"/></svg> <?= e(t('I want to sell my property or land')) ?></a>
      </div>
      <ul class="contact-list contact-list-dark">
        <?php if (setting('phone')): ?><li><a href="tel:<?= e(preg_replace('/[^\d+]/', '', setting('phone'))) ?>"><svg class="ic"><use href="#i-phone"/></svg> <?= e(setting('phone')) ?></a></li><?php endif; ?>
        <?php if (setting('email')): ?><li><a href="mailto:<?= e(setting('email')) ?>"><svg class="ic"><use href="#i-mail"/></svg> <?= e(setting('email')) ?></a></li><?php endif; ?>
        <li><span><svg class="ic"><use href="#i-pin"/></svg> <?= e(setting('address')) ?></span></li>
      </ul>
      <?php if (setting('map_link')): ?>
        <a class="btn btn-ghost btn-block" style="margin-top:20px" href="<?= e(setting('map_link')) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-map"/></svg> <?= e(t('Open in Google Maps')) ?></a>
      <?php endif; ?>
    </div>
    <div class="map map-tall" data-map="<?= e('https://maps.google.com/maps?q=' . rawurlencode(setting('map_query', 'Lombok')) . '&z=10&output=embed') ?>">
      <button type="button" class="btn btn-light map-load"><svg class="ic"><use href="#i-map"/></svg> <?= e(t('Show map')) ?></button>
    </div>
  </div>
</section>
