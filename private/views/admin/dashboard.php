<?php
/** @var array $stats @var array $top @var array $recent */
$checks = [
    [at('Set your WhatsApp number'), wa_number() !== '' && wa_number() !== '6281234567890', admin_url('settings') . '#contact'],
    usd_rate_auto() && (float) setting('usd_rate_live') > 0
        ? [at('USD exchange rate is live (now :rate)', [':rate' => admin_num(usd_rate())]), true, admin_url('settings') . '#currency']
        : [at('Check the USD exchange rate (now :rate)', [':rate' => admin_num(usd_rate())]), setting('usd_rate') !== '16500', admin_url('settings') . '#currency'],
    [at('Add your first real listing'), (int) ml_q('SELECT COUNT(*) FROM listings WHERE is_demo = 0')->fetchColumn() > 0, admin_url('listings/new')],
    [at('Remove the demo listings'), (int) $stats['demo'] === 0, admin_url('settings') . '#demo'],
];
$done = count(array_filter($checks, fn($c) => $c[1]));
?>
<div class="page-title">
  <div><h1><?= e(at("Dashboard")) ?></h1><p class="muted"><?= e(at("Welcome back. Here is what is happening on your website.")) ?></p></div>
  <a class="btn btn-primary" href="<?= e(admin_url('listings/new')) ?>"><?= e(at("+ Add listing")) ?></a>
</div>

<div class="stats">
  <a class="stat" href="<?= e(admin_url('listings', ['status' => 'live'])) ?>"><span><?= e(at("Live listings")) ?></span><strong><?= (int) $stats['live'] ?></strong></a>
  <a class="stat" href="<?= e(admin_url('listings', ['status' => 'draft'])) ?>"><span><?= e(at("Drafts")) ?></span><strong><?= (int) $stats['drafts'] ?></strong></a>
  <a class="stat" href="<?= e(admin_url('listings', ['status' => 'sold'])) ?>"><span><?= e(at("Sold / leased")) ?></span><strong><?= (int) $stats['sold'] ?></strong></a>
  <a class="stat" href="<?= e(admin_url('listings', ['type' => 'land'])) ?>"><span><?= e(at("Land plots")) ?></span><strong><?= (int) $stats['land'] ?></strong></a>
  <div class="stat"><span><?= e(at("Total page views")) ?></span><strong><?= admin_num((int) $stats['views']) ?></strong></div>
</div>

<?php if ($done < count($checks) && ml_admin_is_admin()): ?>
<div class="card checklist">
  <h2><?= e(at("Getting started")) ?> <span class="muted small"><?= e(at(':done / :total done', [':done' => $done, ':total' => count($checks)])) ?></span></h2>
  <ul>
    <?php foreach ($checks as [$label, $ok, $href]): ?>
      <li class="<?= $ok ? 'ok' : '' ?>"><span class="tick"><?= $ok ? '✓' : '' ?></span><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="two-col">
  <div class="card">
    <h2><?= e(at("Most viewed")) ?></h2>
    <?php foreach ($top as $l): ?>
      <a class="row-link" href="<?= e(admin_url('listings/' . $l['id'])) ?>">
        <span class="thumb"><?php if ($l['cover']): ?><img src="<?= e(thumb_url($l['cover'])) ?>" alt=""><?php endif; ?></span>
        <span class="grow"><strong><?= e($l['title_en']) ?></strong><small class="muted"><?= e($l['ref']) ?> · <?= e($l['area_name'] ?? '') ?></small></span>
        <span class="num"><?= admin_num((int) $l['views']) ?> <small class="muted"><?= e(at('views')) ?></small></span>
      </a>
    <?php endforeach; ?>
    <?php if (!$top): ?><p class="muted"><?= e(at("No listings yet.")) ?></p><?php endif; ?>
  </div>
  <div class="card">
    <h2><?= e(at("Recently updated")) ?></h2>
    <?php foreach ($recent as $l): ?>
      <a class="row-link" href="<?= e(admin_url('listings/' . $l['id'])) ?>">
        <span class="thumb"><?php if ($l['cover']): ?><img src="<?= e(thumb_url($l['cover'])) ?>" alt=""><?php endif; ?></span>
        <span class="grow"><strong><?= e($l['title_en']) ?></strong><small class="muted"><?= e(admin_date((string) $l['updated_at'])) ?></small></span>
        <span class="pill pill-<?= (int) $l['published'] ? ($l['availability'] === 'sold' ? 'sold' : 'live') : 'draft' ?>"><?= (int) $l['published'] ? ($l['availability'] === 'sold' ? e(at('Sold')) : e(at('Live'))) : e(at('Draft')) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>
