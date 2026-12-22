<?php /** @var array $areas */ ?>
<div class="page-title">
  <div><h1><?= e(at("Areas")) ?></h1><p class="muted"><?= e(at("The places your listings are in. They appear in the search filters, on the homepage and on the Areas page.")) ?></p></div>
</div>

<div class="card">
  <h2><?= e(at("Add an area")) ?></h2>
  <form method="post" action="<?= e(admin_url('areas')) ?>" class="area-form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row3">
      <label class="f"><span><?= e(at("Name *")) ?></span><input type="text" name="name" required placeholder="<?= e(at("e.g. Tanjung Aan")) ?>"></label>
      <label class="f"><span><?= e(at("Region")) ?></span><input type="text" name="region" placeholder="<?= e(at("e.g. South Lombok")) ?>"></label>
      <label class="f"><span><?= e(at("Order")) ?></span><input type="number" name="sort" value="<?= count($areas) + 1 ?>"></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Short intro (English)")) ?></span><textarea name="intro_en" rows="2"></textarea></label>
      <label class="f"><span><?= e(at("Short intro (Indonesian)")) ?></span><textarea name="intro_id" rows="2"></textarea></label>
    </div>
    <label class="f"><span><?= e(at("Area photo")) ?> <em><?= e(at("optional, landscape photo of the place")) ?></em></span><span class="file-pick"><input type="file" name="image_upload" accept="image/*"><svg class="ic"><use href="#a-upload"/></svg><b><?= e(at("Choose a photo")) ?></b><small><?= e(at("or drop it here")) ?></small></span></label>
    <button class="btn btn-primary" type="submit"><?= e(at("Add area")) ?></button>
  </form>
</div>

<?php foreach ($areas as $a): ?>
<details class="card area-item">
  <summary>
    <span class="area-thumb"><?php if ($img = area_img($a)): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php endif; ?></span>
    <strong><?= e($a['name']) ?></strong>
    <span class="muted"><?= e($a['region']) ?></span>
    <span class="pill pill-live"><?= e(at(':n live', [':n' => (int) $a['cnt']])) ?></span>
    <span class="edit-link"><?= e(at("Edit")) ?></span>
  </summary>
  <form method="post" action="<?= e(admin_url('areas')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
    <div class="hero-edit">
      <div class="hero-prev"><?php if ($img = area_img($a)): ?><img src="<?= e($img) ?>" alt=""><?php endif; ?></div>
      <label class="f"><span><?= e(at("Area photo")) ?> <em><?= e(at("landscape photo of the place; leave empty to keep the current one")) ?></em></span><span class="file-pick"><input type="file" name="image_upload" accept="image/*"><svg class="ic"><use href="#a-upload"/></svg><b><?= e(at("Choose a photo")) ?></b><small><?= e(at("or drop it here")) ?></small></span></label>
    </div>
    <div class="row3">
      <label class="f"><span><?= e(at("Name *")) ?></span><input type="text" name="name" required value="<?= e($a['name']) ?>"></label>
      <label class="f"><span><?= e(at("Region")) ?></span><input type="text" name="region" value="<?= e($a['region']) ?>"></label>
      <label class="f"><span><?= e(at("Order")) ?></span><input type="number" name="sort" value="<?= (int) $a['sort'] ?>"></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Short intro (English)")) ?></span><textarea name="intro_en" rows="3"><?= e($a['intro_en']) ?></textarea></label>
      <label class="f"><span><?= e(at("Short intro (Indonesian)")) ?></span><textarea name="intro_id" rows="3"><?= e($a['intro_id']) ?></textarea></label>
    </div>
    <div class="btn-row">
      <button class="btn btn-primary" type="submit"><?= e(at("Save")) ?></button>
      <button class="btn btn-danger-ghost" type="submit" name="action" value="delete" data-confirm-click="<?= e(at('Delete the area “:name”? Its listings stay, but without an area.', [':name' => $a['name']])) ?>"><?= e(at("Delete area")) ?></button>
    </div>
  </form>
</details>
<?php endforeach; ?>
