<?php
$siteName = setting('site_name');
$hero = setting('why_image') ?: setting('hero_image');
$stats = ml_q("SELECT COUNT(*) AS n, SUM(type = 'land') AS land, COUNT(DISTINCT area_id) AS areas FROM listings WHERE published = 1")->fetch();
?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span><span><?= e(t('About us')) ?></span></nav>
    <h1><?= e(t('About :site', [':site' => $siteName])) ?></h1>
    <p class="lead"><?= e(setting_l('tagline')) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container about-split">
    <div class="prose prose-lg"><?= paragraphs(setting_l('about')) ?>
      <a class="btn btn-wa btn-lg" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => $siteName]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Talk to us on WhatsApp')) ?></a>
    </div>
    <div class="about-visual">
      <?php if ($hero): ?><img src="<?= e(upload_url($hero)) ?>" alt="Lombok" loading="lazy"><?php endif; ?>
      <?php $statItems = array_filter([[(int) $stats['n'], t('listings')], [(int) $stats['land'], t('land plots')], [(int) $stats['areas'], t('areas')]], fn($s) => $s[0] > 0); ?>
      <?php if ($statItems): /* hide the numbers while they are zero */ ?>
      <ul class="about-stats">
        <?php foreach ($statItems as [$num, $lbl]): ?><li><strong><?= $num ?></strong><span><?= e($lbl) ?></span></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</section>
<section class="section section-tint">
  <div class="container">
    <div class="section-head"><div class="sh-main"><h2><?= e(t('How we work')) ?></h2></div></div>
    <div class="why-grid">
      <div class="why"><span class="why-ic"><svg class="ic"><use href="#i-compass"/></svg></span><h3><?= e(t('We live here')) ?></h3><p><?= e(t('Our team knows every bay, village and access road, from Sekotong to Ekas.')) ?></p></div>
      <div class="why"><span class="why-ic"><svg class="ic"><use href="#i-shield"/></svg></span><h3><?= e(t('Checked before listed')) ?></h3><p><?= e(t('We check the certificate, zoning and access of every property before it goes online.')) ?></p></div>
      <div class="why"><span class="why-ic"><svg class="ic"><use href="#i-tag"/></svg></span><h3><?= e(t('Honest pricing')) ?></h3><p><?= e(t('Clear prices in rupiah with a USD guide, and the total price for land shown per are.')) ?></p></div>
      <div class="why"><span class="why-ic"><svg class="ic"><use href="#i-chat"/></svg></span><h3><?= e(t('Fast on WhatsApp')) ?></h3><p><?= e(t('Ask a question in English or Indonesian and get a real answer, usually within the hour.')) ?></p></div>
    </div>
  </div>
</section>
