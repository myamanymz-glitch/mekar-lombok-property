<?php
/** @var string $name  @var string $selected  @var string $placeholder */
$steps = [500000000, 1000000000, 2000000000, 3000000000, 5000000000, 7500000000, 10000000000, 15000000000, 20000000000];
?>
<select name="<?= e($name) ?>" class="price-select">
  <option value=""><?= e($placeholder) ?></option>
  <?php foreach ($steps as $v): ?>
    <option value="<?= $v ?>" data-idr="<?= e(fmt_idr($v)) ?>" data-usd="<?= e(fmt_usd($v)) ?>"<?= (string) $v === (string) $selected ? ' selected' : '' ?>><?= e(fmt_idr($v)) ?></option>
  <?php endforeach; ?>
</select>
