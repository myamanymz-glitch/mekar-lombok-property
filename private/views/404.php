<section class="section">
  <div class="container empty empty-page">
    <svg class="brand-mark"><use href="#i-bloom"/></svg>
    <h1><?= e(t('This page could not be found')) ?></h1>
    <p><?= e(t('The listing may have been sold or removed. Have a look at what is available now.')) ?></p>
    <div class="empty-actions">
      <a class="btn btn-primary" href="<?= e(url('listings')) ?>"><?= e(t('View all listings')) ?></a>
      <a class="btn btn-ghost" href="<?= e(url()) ?>"><?= e(t('Home')) ?></a>
    </div>
  </div>
</section>
