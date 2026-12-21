<?php
/** @var ?array $l @var array $photos @var string $token @var array $areas */
$v = fn(string $k, $d = '') => $l[$k] ?? $d;
$isNew = !$l;
$landM2 = (float) $v('land_m2', 0);
$landUnit = $landM2 >= 10000 && fmod($landM2, 10000) == 0 ? 'ha' : 'are';
$landVal = $landM2 > 0 ? rtrim(rtrim(number_format($landM2 / ($landUnit === 'ha' ? 10000 : 100), 2, '.', ''), '0'), '.') : '';
$feats = array_filter(explode(',', (string) $v('features')));
$num = fn($x) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.'); // 250.0 -> "250", 12.5 -> "12.5"
?>
<div class="page-title">
  <div>
    <p class="crumb"><a href="<?= e(admin_url('listings')) ?>"><?= e(at("← All listings")) ?></a></p>
    <h1><?= $isNew ? e(at('Add a listing')) : e($v('title_en')) ?></h1>
    <?php if (!$isNew): ?><p class="muted"><?= e($v('ref')) ?> · <?= e(at(':n views · last saved :date', [':n' => (int) $v('views'), ':date' => admin_date((string) $v('updated_at'))])) ?></p><?php endif; ?>
  </div>
  <?php if (!$isNew): ?><a class="btn btn-ghost" href="<?= e(url('listing/' . $v('slug'), [], 'en')) ?>" target="_blank"><svg class="ic"><use href="#a-eye"/></svg> <?= e(at("View on website")) ?></a><?php endif; ?>
</div>

<form method="post" action="<?= e($isNew ? admin_url('listings/save') : admin_url('listings/' . $v('id'))) ?>" class="edit-form" id="editForm" data-listing="<?= (int) $v('id', 0) ?>" data-token="<?= e($token) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="photo_token" value="<?= e($token) ?>">
  <input type="hidden" name="photo_order" id="photoOrder" value="<?= e(implode(',', array_column($photos, 'id'))) ?>">

  <div class="edit-grid">
    <div class="edit-main">

      <section class="card">
        <h2><?= e(at("Photos")) ?></h2>
        <p class="muted small"><?= e(at("Drag photos to change the order. The first photo is the cover. Photos are resized automatically, so you can upload straight from your phone or camera.")) ?></p>
        <div class="photos" id="photos">
          <?php foreach ($photos as $ph): ?>
            <div class="photo" draggable="true" data-id="<?= (int) $ph['id'] ?>">
              <img src="<?= e(thumb_url($ph['file'])) ?>" alt="">
              <button type="button" class="photo-del" title="<?= e(at("Delete photo")) ?>">×</button>
            </div>
          <?php endforeach; ?>
          <label class="photo-add" id="dropZone">
            <input type="file" id="photoInput" accept="image/*" multiple hidden>
            <svg class="ic"><use href="#a-upload"/></svg>
            <span><?= e(at("Add photos")) ?><small><?= e(at("or drop them here")) ?></small></span>
          </label>
        </div>
      </section>

      <section class="card">
        <h2><?= e(at("Title & description")) ?></h2>
        <div class="lang-tabs" data-tabs>
          <button type="button" class="on" data-tab="en">English</button>
          <button type="button" data-tab="id">Bahasa Indonesia <small><?= e(at('(optional)')) ?></small></button>
        </div>
        <div data-pane="en">
          <label class="f"><span><?= e(at("Title *")) ?></span><input type="text" name="title_en" value="<?= e($v('title_en')) ?>" required maxlength="140" placeholder="<?= e(at("e.g. Modern 3-Bedroom Pool Villa near Kuta Beach")) ?>"></label>
          <label class="f"><span><?= e(at("Short summary")) ?> <em><?= e(at("shown under the title and on Google")) ?></em></span><textarea name="summary_en" rows="2" maxlength="300"><?= e($v('summary_en')) ?></textarea></label>
          <label class="f"><span><?= e(at("Full description")) ?> <em><?= e(at("leave an empty line between paragraphs")) ?></em></span><textarea name="desc_en" rows="9"><?= e($v('desc_en')) ?></textarea></label>
        </div>
        <div data-pane="id" hidden>
          <p class="hint"><?= e(at("If you leave these empty, the Indonesian website shows the English text.")) ?></p>
          <label class="f"><span>Judul</span><input type="text" name="title_id" value="<?= e($v('title_id')) ?>" maxlength="140"></label>
          <label class="f"><span>Ringkasan singkat</span><textarea name="summary_id" rows="2" maxlength="300"><?= e($v('summary_id')) ?></textarea></label>
          <label class="f"><span>Deskripsi lengkap</span><textarea name="desc_id" rows="9"><?= e($v('desc_id')) ?></textarea></label>
        </div>
      </section>

      <section class="card">
        <h2><?= e(at("Property details")) ?></h2>
        <div class="row3">
          <label class="f"><span><?= e(at("Type")) ?></span>
            <select name="type" id="typeSel">
              <?php foreach (ml_types() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('type', 'villa') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
            </select></label>
          <label class="f"><span><?= e(at("Offer")) ?></span>
            <select name="offer">
              <?php foreach (ml_offers() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('offer', 'sale') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
            </select></label>
          <label class="f"><span><?= e(at("Availability")) ?></span>
            <select name="availability">
              <?php foreach (ml_availabilities() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('availability', 'available') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
            </select></label>
        </div>
        <div class="row3">
          <label class="f"><span><?= e(at("Land size")) ?></span>
            <span class="combo"><input type="text" inputmode="decimal" name="land_size" value="<?= e($landVal) ?>" placeholder="<?= e(at("e.g. 4")) ?>">
              <select name="land_unit"><?php foreach (['are' => 'are', 'm2' => 'm²', 'ha' => 'ha'] as $k => $lbl): ?><option value="<?= $k ?>"<?= $landUnit === $k ? ' selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select>
            </span></label>
          <label class="f not-land"><span><?= e(at("Building size (m²)")) ?></span><input type="text" inputmode="decimal" name="building_m2" value="<?= e($num($v('building_m2'))) ?>"></label>
          <label class="f not-land"><span><?= e(at("Year built")) ?></span><input type="text" inputmode="numeric" name="year_built" value="<?= e((string) $v('year_built')) ?>" maxlength="4"></label>
        </div>
        <div class="row3 not-land">
          <label class="f"><span><?= e(at("Bedrooms")) ?></span><input type="number" min="0" max="99" name="bedrooms" value="<?= e((string) $v('bedrooms')) ?>"></label>
          <label class="f"><span><?= e(at("Bathrooms")) ?></span><input type="number" min="0" max="99" name="bathrooms" value="<?= e((string) $v('bathrooms')) ?>"></label>
          <span></span>
        </div>
        <div class="row3">
          <label class="f"><span><?= e(at("Certificate")) ?></span>
            <select name="certificate"><option value="">—</option>
              <?php foreach (ml_certificates() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('certificate') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
            </select></label>
          <label class="f"><span><?= e(at("Zoning")) ?></span>
            <select name="zoning"><option value="">—</option>
              <?php foreach (ml_zonings() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('zoning') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
            </select></label>
          <span></span>
        </div>
        <div class="f"><span><?= e(at("Features")) ?></span>
          <div class="checks">
            <?php foreach (ml_features() as $k => $lbl): ?>
              <label><input type="checkbox" name="features[]" value="<?= e($k) ?>"<?= in_array($k, $feats, true) ? ' checked' : '' ?>><span><?= e(at($lbl)) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="card">
        <h2><?= e(at("Location")) ?></h2>
        <div class="row2">
          <label class="f"><span><?= e(at("Area")) ?></span>
            <select name="area_id"><option value=""><?= e(at("— Choose area —")) ?></option>
              <?php foreach ($areas as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) $v('area_id') === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
            </select>
            <small class="hint"><a href="<?= e(admin_url('areas')) ?>" target="_blank"><?= e(at("Manage areas")) ?></a></small></label>
          <label class="f"><span><?= e(at("Address / village")) ?></span><input type="text" name="address" value="<?= e($v('address')) ?>" placeholder="<?= e(at("e.g. Desa Sengkol, Pujut, Lombok Tengah")) ?>"></label>
        </div>
        <label class="f"><span><?= e(at("Google Maps link")) ?> <em><?= e(at("paste it and the coordinates fill in by themselves")) ?></em></span><input type="text" id="mapsLink" placeholder="https://maps.google.com/…  or  -8.8930, 116.2770"></label>
        <div class="row2">
          <label class="f"><span><?= e(at("Latitude")) ?></span><input type="text" name="lat" id="lat" value="<?= e((string) $v('lat')) ?>" placeholder="-8.8930"></label>
          <label class="f"><span><?= e(at("Longitude")) ?></span><input type="text" name="lng" id="lng" value="<?= e((string) $v('lng')) ?>" placeholder="116.2770"></label>
        </div>
        <p class="hint"><?= e(at("Without coordinates, the map uses the address and area.")) ?></p>
      </section>
    </div>

    <aside class="edit-side">
      <section class="card">
        <h2><?= e(at("Publish")) ?></h2>
        <label class="toggle"><input type="checkbox" name="published" value="1"<?= $isNew || (int) $v('published') ? ' checked' : '' ?>><span></span><?= e(at("Visible on the website")) ?></label>
        <label class="toggle"><input type="checkbox" name="featured" value="1"<?= (int) $v('featured') ? ' checked' : '' ?>><span></span><?= e(at("Featured on the homepage")) ?></label>
        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= e($isNew ? at('Create listing') : at('Save changes')) ?></button>
      </section>

      <section class="card">
        <h2><?= e(at("Price")) ?></h2>
        <label class="f"><span><?= e(at('Price in IDR')) ?> <em><?= e(at('0 or empty = “price on request”')) ?></em></span>
          <input type="text" inputmode="numeric" name="price" id="priceIn" value="<?= (int) $v('price') ? e(number_format((int) $v('price'), 0, '.', ',')) : '' ?>" placeholder="<?= e(at("e.g. 4,200,000,000")) ?>"></label>
        <p class="price-preview" id="pricePreview"></p>
        <label class="f"><span><?= e(at("The price is")) ?></span>
          <select name="price_unit">
            <?php foreach (ml_price_units() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('price_unit', 'total') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
          </select></label>
        <label class="f"><span><?= e(at("Ownership")) ?></span>
          <select name="tenure" id="tenureSel">
            <?php foreach (ml_tenures() as $k => $lbl): ?><option value="<?= e($k) ?>"<?= $v('tenure', 'freehold') === $k ? ' selected' : '' ?>><?= e(at($lbl)) ?></option><?php endforeach; ?>
          </select></label>
        <label class="f lease-only"><span><?= e(at("Lease period (years)")) ?></span><input type="number" min="0" max="99" name="lease_years" value="<?= e((string) $v('lease_years')) ?>"></label>
      </section>

      <section class="card">
        <h2><?= e(at("Web address")) ?></h2>
        <label class="f"><span><?= e(at("URL name")) ?> <em><?= e(at("leave empty to use the title")) ?></em></span><input type="text" name="slug" value="<?= e($v('slug')) ?>"></label>
        <?php if (!$isNew): ?><p class="hint small"><?= e(at("…/listing/")) ?><?= e($v('slug')) ?></p><?php endif; ?>
      </section>

      <?php if (!$isNew && ml_admin_is_admin()): ?>
      <section class="card danger-zone">
        <h2><?= e(at("Danger zone")) ?></h2>
        <button class="btn btn-danger btn-block" type="submit" form="deleteForm"><?= e(at("Delete this listing")) ?></button>
      </section>
      <?php endif; ?>
    </aside>
  </div>

  <div class="savebar">
    <span class="muted small" id="dirtyNote"></span>
    <button class="btn btn-primary" type="submit"><?= e($isNew ? at('Create listing') : at('Save changes')) ?></button>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(admin_url('listings/' . $v('id') . '/delete')) ?>" id="deleteForm" data-confirm="<?= e(at("Delete this listing and all its photos? This cannot be undone.")) ?>">
  <?= csrf_field() ?>
</form>
<?php endif; ?>
