<?php $siteName = setting('site_name'); ?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span><span><?= e(t('Services')) ?></span></nav>
    <h1><?= e(t('Our services')) ?></h1>
    <p class="lead"><?= e(t('One local team for buying, selling, renting and checking property in Lombok.')) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container">
    <div class="services">
      <?php foreach (ml_services() as [$name, $desc]): ?>
        <div class="service reveal"><h3><?= e(t($name)) ?></h3><p><?= e(t($desc)) ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="results-help">
      <div>
        <h3><?= e(t('Not sure where to start?')) ?></h3>
        <p><?= e(t('Tell us what you have in mind and we will tell you honestly how we can help.')) ?></p>
      </div>
      <a class="btn btn-wa" href="<?= e(wa_link(t('Hello :site, I would like to ask about your services.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Talk to us on WhatsApp')) ?></a>
    </div>
  </div>
</section>
