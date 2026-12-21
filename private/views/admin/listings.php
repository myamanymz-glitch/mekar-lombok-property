<?php
/** @var array $rows @var string $q @var string $status @var string $type */
$back = $_SERVER['REQUEST_URI'] ?? admin_url('listings');
?>
<div class="page-title">
  <div><h1><?= e(at("Listings")) ?></h1><p class="muted"><?= e(at(':n shown', [':n' => count($rows)])) ?></p></div>
  <a class="btn btn-primary" href="<?= e(admin_url('listings/new')) ?>"><?= e(at("+ Add listing")) ?></a>
</div>

<form class="toolbar" method="get" action="<?= e(admin_url('listings')) ?>">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(at("Search title, ref or area…")) ?>">
  <select name="status" onchange="this.form.submit()">
    <?php foreach (['' => 'All statuses', 'live' => 'Live', 'draft' => 'Drafts', 'sold' => 'Sold / leased', 'featured' => 'Featured'] as $k => $v): ?>
      <option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e(at($v)) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="type" onchange="this.form.submit()">
    <option value=""><?= e(at("All types")) ?></option>
    <?php foreach (ml_types() as $k => $v): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e(at($v)) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-ghost" type="submit"><?= e(at("Search")) ?></button>
</form>

<div class="card card-flush">
  <?php if (!$rows): ?>
    <p class="empty-note"><?= e(at("No listings found.")) ?> <a href="<?= e(admin_url('listings/new')) ?>"><?= e(at("Add one")) ?></a>.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th></th><th><?= e(at("Listing")) ?></th><th><?= e(at("Price")) ?></th><th><?= e(at("Status")) ?></th><th class="hide-sm"><?= e(at("Views")) ?></th><th class="right"><?= e(at("Actions")) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $l): ?>
      <tr>
        <td class="t-thumb"><a href="<?= e(admin_url('listings/' . $l['id'])) ?>" class="thumb"><?php if ($l['cover']): ?><img src="<?= e(thumb_url($l['cover'])) ?>" alt=""><?php endif; ?></a></td>
        <td>
          <a class="t-title" href="<?= e(admin_url('listings/' . $l['id'])) ?>"><?= e($l['title_en']) ?></a>
          <small class="muted"><?= e($l['ref']) ?> · <?= e(at(ml_types()[$l['type']] ?? $l['type'])) ?> · <?= e($l['area_name'] ?? at('No area')) ?><?= (int) $l['is_demo'] ? ' · <em>' . e(at('demo')) . '</em>' : '' ?></small>
        </td>
        <td class="nowrap"><?= (int) $l['price'] ? e(admin_idr((int) $l['price']) . ($l['price_unit'] === 'per_are' ? ' /are' : ($l['price_unit'] === 'per_year' ? ' ' . at('/yr') : ''))) : '<span class="muted">' . e(at('On request')) . '</span>' ?></td>
        <td>
          <form method="post" action="<?= e(admin_url('listings/' . $l['id'] . '/publish')) ?>" class="inline">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="pill pill-btn pill-<?= (int) $l['published'] ? ($l['availability'] === 'sold' ? 'sold' : 'live') : 'draft' ?>" title="<?= e((int) $l['published'] ? at('Click to unpublish') : at('Click to publish')) ?>"><?= (int) $l['published'] ? ($l['availability'] === 'sold' ? e(at('Sold')) : ($l['availability'] === 'under_offer' ? e(at('Under offer')) : e(at('Live')))) : e(at('Draft')) ?></button>
          </form>
        </td>
        <td class="hide-sm"><?= admin_num((int) $l['views']) ?></td>
        <td class="right nowrap actions">
          <form method="post" action="<?= e(admin_url('listings/' . $l['id'] . '/feature')) ?>" class="inline">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="icon-btn<?= (int) $l['featured'] ? ' starred' : '' ?>" title="<?= e((int) $l['featured'] ? at('Featured on homepage (click to remove)') : at('Feature on homepage')) ?>"><svg class="ic"><use href="#a-star"/></svg></button>
          </form>
          <a class="icon-btn" href="<?= e(url('listing/' . $l['slug'], [], 'en')) ?>" target="_blank" title="<?= e(at("View on website")) ?>"><svg class="ic"><use href="#a-eye"/></svg></a>
          <a class="icon-btn" href="<?= e(admin_url('listings/' . $l['id'])) ?>" title="<?= e(at("Edit")) ?>"><svg class="ic"><use href="#a-edit"/></svg></a>
          <form method="post" action="<?= e(admin_url('listings/' . $l['id'] . '/duplicate')) ?>" class="inline">
            <?= csrf_field() ?><button class="icon-btn" title="<?= e(at("Duplicate")) ?>"><svg class="ic"><use href="#a-copy"/></svg></button>
          </form>
          <?php if (ml_admin_is_admin()): ?><form method="post" action="<?= e(admin_url('listings/' . $l['id'] . '/delete')) ?>" class="inline" data-confirm="<?= e(at('Delete “:title” and its photos? This cannot be undone.', [':title' => $l['title_en']])) ?>">
            <?= csrf_field() ?><button class="icon-btn danger" title="<?= e(at("Delete")) ?>"><svg class="ic"><use href="#a-trash"/></svg></button>
          </form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
