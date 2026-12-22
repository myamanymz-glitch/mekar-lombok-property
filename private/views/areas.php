<?php /** @var array $areas */ ?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span><span><?= e(t('Areas')) ?></span></nav>
    <h1><?= e(t('Areas of Lombok')) ?></h1>
    <p class="lead"><?= e(t('Each part of Lombok has its own character. Find the one that fits the way you want to live or invest.')) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container area-grid">
    <?php foreach ($areas as $a): ?>
      <a class="area-big reveal" href="<?= e(url('listings', ['area' => $a['slug']])) ?>">
        <span class="area-img"><?php if ($img = area_img($a)): ?><img src="<?= e($img) ?>" alt="<?= e($a['name']) ?>" loading="lazy"><?php else: ?><svg class="brand-mark"><use href="#i-bloom"/></svg><?php endif; ?></span>
        <span class="area-big-body">
          <small><?= e(t($a['region'])) ?></small>
          <strong><?= e($a['name']) ?></strong>
          <span><?= e(L($a, 'intro')) ?></span>
          <span class="area-count"><?= e(area_count((int) $a['cnt'])) ?> <svg class="ic"><use href="#i-arrow"/></svg></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
