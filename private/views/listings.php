<?php
/** @var array $f @var array $res @var ?array $area @var string $heading */
$fv = fn(string $k) => $f[$k] ?? '';
$pageUrl = fn(int $n) => url('listings', $f + ['page' => $n > 1 ? $n : null]);
$kind = $f['kind'] ?? '';

// Active filter chips (each one removable)
$chips = [];
$without = fn(string $k) => url('listings', array_diff_key($f, [$k => 1]));
if (!empty($f['q'])) $chips[] = ['“' . $f['q'] . '”', $without('q')];
if (!empty($f['area'])) $chips[] = [$area['name'] ?? $f['area'], $without('area')];
if (!empty($f['type'])) $chips[] = [label(ml_types(), $f['type']), $without('type')];
if (!empty($f['offer'])) $chips[] = [label(ml_offers(), $f['offer']), $without('offer')];
if (!empty($f['tenure'])) $chips[] = [label(ml_tenures(), $f['tenure']), $without('tenure')];
if (!empty($f['min'])) $chips[] = [t('Min.') . ' ' . fmt_idr((int) $f['min']), $without('min')];
if (!empty($f['max'])) $chips[] = [t('Max.') . ' ' . fmt_idr((int) $f['max']), $without('max')];
if (!empty($f['beds'])) $chips[] = [(int) $f['beds'] . '+ ' . t('beds'), $without('beds')];
if (!empty($f['land'])) $chips[] = ['≥ ' . (int) $f['land'] . ' are', $without('land')];
$activeCount = count($chips);
$from = ($res['page'] - 1) * (int) ml_cfg('per_page', 12) + 1;
$to = $from + count($res['rows']) - 1;
?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url()) ?>"><?= e(t('Home')) ?></a><span class="sep">/</span><?php if ($area): ?><a href="<?= e(url('areas')) ?>"><?= e(t('Areas')) ?></a><span class="sep">/</span><?php endif; ?><span aria-current="page"><?= e($heading) ?></span></nav>
    <div class="page-head-row">
      <div>
        <h1><?= e($heading) ?></h1>
        <?php if ($area && L($area, 'intro')): ?><p class="lead"><?= e(L($area, 'intro')) ?></p><?php endif; ?>
      </div>
    </div>
    <nav class="kind-tabs" aria-label="<?= e(t('Looking for')) ?>">
      <?php foreach (['' => t('All'), 'property' => t('Properties'), 'land' => t('Land')] as $k => $lbl): ?>
        <a href="<?= e(url('listings', array_merge(array_diff_key($f, ['type' => 1, 'kind' => 1, 'beds' => 1]), ['kind' => $k]))) ?>"<?= $kind === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<section class="results-section">
  <div class="container results-layout">
    <aside class="filters" id="filters" aria-label="<?= e(t('Filters')) ?>">
      <form method="get" action="<?= e(url('listings')) ?>" class="filter-form">
        <div class="filters-head">
          <h2><?= e(t('Filters')) ?></h2>
          <?php if ($activeCount): ?><a class="filters-clear" href="<?= e(url('listings', $kind ? ['kind' => $kind] : [])) ?>"><?= e(t('Clear all')) ?></a><?php endif; ?>
          <button type="button" class="icon-btn filters-close" data-close-filters aria-label="<?= e(t('Close')) ?>"><svg class="ic"><use href="#i-close"/></svg></button>
        </div>
        <?php if ($kind): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>

        <div class="fgroup">
          <label class="field"><span><?= e(t('Keyword or reference')) ?></span>
            <span class="input-ic"><svg class="ic"><use href="#i-search"/></svg><input type="search" name="q" value="<?= e($fv('q')) ?>" placeholder="<?= e(t('e.g. ocean view, MLP-0003')) ?>"></span></label>
          <label class="field"><span><?= e(t('Area')) ?></span>
            <select name="area"><option value=""><?= e(t('All of Lombok')) ?></option>
              <?php foreach (ml_areas() as $a): ?><option value="<?= e($a['slug']) ?>"<?= $fv('area') === $a['slug'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
            </select></label>
          <label class="field"><span><?= e(t('Type')) ?></span>
            <select name="type"><option value=""><?= e(t('Any type')) ?></option>
              <?php foreach (ml_types() as $k => $v): ?>
                <?php if ($kind === 'land' && $k !== 'land') continue; if ($kind === 'property' && $k === 'land') continue; ?>
                <option value="<?= e($k) ?>"<?= $fv('type') === $k ? ' selected' : '' ?>><?= e(t($v)) ?></option>
              <?php endforeach; ?>
            </select></label>
        </div>

        <div class="fgroup">
          <div class="field"><span><?= e(t('Price')) ?></span>
            <div class="field-row">
              <?= ml_view('partials/price_options', ['name' => 'min', 'selected' => $fv('min'), 'placeholder' => t('Min.')]) ?>
              <?= ml_view('partials/price_options', ['name' => 'max', 'selected' => $fv('max'), 'placeholder' => t('Max.')]) ?>
            </div>
          </div>
          <div class="field"><span><?= e(t('Offer')) ?></span>
            <div class="pills">
              <label><input type="radio" name="offer" value=""<?= $fv('offer') === '' ? ' checked' : '' ?>><span><?= e(t('All')) ?></span></label>
              <?php foreach (ml_offers() as $k => $v): ?><label><input type="radio" name="offer" value="<?= e($k) ?>"<?= $fv('offer') === $k ? ' checked' : '' ?>><span><?= e(t($v)) ?></span></label><?php endforeach; ?>
            </div>
          </div>
          <div class="field"><span><?= e(t('Ownership')) ?></span>
            <div class="pills">
              <label><input type="radio" name="tenure" value=""<?= $fv('tenure') === '' ? ' checked' : '' ?>><span><?= e(t('All')) ?></span></label>
              <?php foreach (ml_tenures() as $k => $v): ?><label><input type="radio" name="tenure" value="<?= e($k) ?>"<?= $fv('tenure') === $k ? ' checked' : '' ?>><span><?= e(t($v)) ?></span></label><?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="fgroup">
          <?php if ($kind !== 'land'): ?>
          <div class="field"><span><?= e(t('Bedrooms')) ?></span>
            <div class="pills pills-num">
              <?php foreach (['' => t('Any'), '1' => '1+', '2' => '2+', '3' => '3+', '4' => '4+', '5' => '5+'] as $k => $v): ?><label><input type="radio" name="beds" value="<?= e((string) $k) ?>"<?= $fv('beds') === (string) $k ? ' checked' : '' ?>><span><?= e($v) ?></span></label><?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
          <label class="field"><span><?= e(t('Min. land size')) ?></span>
            <select name="land"><option value=""><?= e(t('Any')) ?></option>
              <?php foreach ([2, 5, 10, 25, 50, 100] as $v): ?><option value="<?= $v ?>"<?= $fv('land') === (string) $v ? ' selected' : '' ?>><?= $v ?> are<?= $v >= 100 ? ' (1 ha)' : '' ?></option><?php endforeach; ?>
            </select></label>
        </div>

        <input type="hidden" name="sort" value="<?= e($fv('sort')) ?>">
        <div class="filter-actions">
          <button class="btn btn-primary btn-block" type="submit"><?= e(t('Show results')) ?></button>
        </div>
      </form>
    </aside>

    <div class="results">
      <div class="results-bar">
        <p class="results-count">
          <?php if ($res['total']): ?>
            <?= e(t('Showing :from–:to of :total', [':from' => $from, ':to' => $to, ':total' => $res['total']])) ?>
          <?php else: ?>
            <?= e(t('No results')) ?>
          <?php endif; ?>
        </p>
        <div class="results-tools">
          <button type="button" class="btn btn-ghost btn-sm filters-open" data-open-filters><svg class="ic"><use href="#i-filter"/></svg> <?= e(t('Filters')) ?><?= $activeCount ? ' <span class="count">' . $activeCount . '</span>' : '' ?></button>
          <form method="get" action="<?= e(url('listings')) ?>" class="sort-form">
            <?php foreach ($f as $k => $v): if ($k === 'sort') continue; ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
            <label><span class="sort-label"><?= e(t('Sort by')) ?></span>
              <select name="sort" data-autosubmit>
                <?php foreach (['' => t('Recommended'), 'price_asc' => t('Price: low to high'), 'price_desc' => t('Price: high to low'), 'land_desc' => t('Largest land')] as $k => $v): ?>
                  <option value="<?= e($k) ?>"<?= $fv('sort') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
              </select></label>
          </form>
        </div>
      </div>

      <?php if ($chips): ?>
        <div class="active-chips">
          <?php foreach ($chips as [$txt, $href]): ?><a class="fchip" href="<?= e($href) ?>" aria-label="<?= e(t('Remove filter')) ?>: <?= e($txt) ?>"><?= e($txt) ?><svg class="ic"><use href="#i-close"/></svg></a><?php endforeach; ?>
          <a class="fchip-clear" href="<?= e(url('listings', $kind ? ['kind' => $kind] : [])) ?>"><?= e(t('Clear all')) ?></a>
        </div>
      <?php endif; ?>

      <?php if ($res['rows']): ?>
        <div class="grid cards cards-2">
          <?php foreach ($res['rows'] as $l) echo ml_view('partials/card', ['l' => $l]); ?>
        </div>
        <?php if ($res['pages'] > 1): ?>
          <nav class="pager" aria-label="<?= e(t('Pages')) ?>">
            <?php if ($res['page'] > 1): ?><a href="<?= e($pageUrl($res['page'] - 1)) ?>" rel="prev" aria-label="<?= e(t('Previous')) ?>"><svg class="ic"><use href="#i-left"/></svg></a><?php endif; ?>
            <?php for ($i = 1; $i <= $res['pages']; $i++): ?>
              <?php if ($i === $res['page']): ?><span class="on" aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e($pageUrl($i)) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($res['page'] < $res['pages']): ?><a href="<?= e($pageUrl($res['page'] + 1)) ?>" rel="next" aria-label="<?= e(t('Next')) ?>"><svg class="ic"><use href="#i-right"/></svg></a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty">
          <svg class="brand-mark"><use href="#i-bloom"/></svg>
          <?php if ($f): ?>
          <h2><?= e(t('No listings match your search')) ?></h2>
          <p><?= e(t('Try fewer filters, or tell us what you need. Many properties are sold before they are published.')) ?></p>
          <?php else: ?>
          <h2><?= e(t('New listings coming soon')) ?></h2>
          <p><?= e(t('We are preparing our next properties. Tell us what you are looking for and we will let you know first.')) ?></p>
          <?php endif; ?>
          <div class="empty-actions">
            <?php if ($f): ?><a class="btn btn-ghost" href="<?= e(url('listings')) ?>"><?= e(t('Clear all')) ?></a><?php endif; ?>
            <a class="btn btn-wa" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => setting('site_name')]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Ask us on WhatsApp')) ?></a>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($res['rows']): /* the empty box above already has the same WhatsApp button */ ?>
      <div class="results-help">
        <div>
          <h3><?= e(t('Can’t find what you are looking for?')) ?></h3>
          <p><?= e(t('Tell us your budget and wishes. We often know of properties before they are listed.')) ?></p>
        </div>
        <a class="btn btn-wa" href="<?= e(wa_link(t('Hello :site, I am looking for a property in Lombok.', [':site' => setting('site_name')]))) ?>" target="_blank" rel="noopener"><svg class="ic"><use href="#i-wa"/></svg> <?= e(t('Ask us on WhatsApp')) ?></a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<div class="filters-backdrop" data-close-filters></div>
