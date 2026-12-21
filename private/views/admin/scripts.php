<?php
$s = fn(string $k) => setting($k);
$on = setting('scripts_on', '1') === '1';
$slots = [
    ['code_head', at('Header code'), at('Placed inside <head>, on every page.'), at('Google tag (gtag.js) for Google Ads / Analytics, Google Tag Manager (first part), Meta Pixel, site verification meta tags.')],
    ['code_body', at('Body code'), at('Placed right after the opening <body> tag.'), at('Google Tag Manager (noscript part).')],
    ['code_footer', at('Footer code'), at('Placed just before the closing </body> tag.'), at('Chat widgets, conversion scripts and anything that should load last.')],
];
?>
<div class="page-title">
  <div><h1><?= e(at('Scripts')) ?></h1><p class="muted"><?= e(at('Add tracking and marketing code to the website: Google Ads, Analytics, Tag Manager, Meta Pixel and similar.')) ?></p></div>
</div>

<form method="post" action="<?= e(admin_url('scripts')) ?>" class="settings scripts">
  <?= csrf_field() ?>

  <section class="card">
    <label class="toggle"><input type="checkbox" name="scripts_on" value="1"<?= $on ? ' checked' : '' ?>><span></span><?= e(at('Scripts are active on the website')) ?></label>
    <p class="hint"><?= e(at('Turn this off to pause all scripts below without deleting them, for example to check whether a script is slowing the website down.')) ?></p>
    <p class="warn"><?= e(at('Only paste code from a source you trust (Google, Meta…). The code runs on every page of the public website exactly as pasted. The admin panel never loads it.')) ?></p>
  </section>

  <?php foreach ($slots as [$key, $label, $where, $examples]): ?>
  <section class="card" id="<?= e($key) ?>">
    <h2><?= e($label) ?></h2>
    <p class="hint"><?= e($where) ?> <?= e(at('Use for:')) ?> <?= e($examples) ?></p>
    <label class="f"><span class="sr-only"><?= e($label) ?></span><textarea name="<?= e($key) ?>" rows="9" class="code" spellcheck="false" autocomplete="off" autocapitalize="off" placeholder="<!-- <?= e(at('paste code here')) ?> -->"><?= e($s($key)) ?></textarea></label>
  </section>
  <?php endforeach; ?>

  <div class="savebar"><span></span><button class="btn btn-primary" type="submit"><?= e(at('Save scripts')) ?></button></div>
</form>
