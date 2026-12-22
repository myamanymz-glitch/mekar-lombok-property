<?php
$s = fn(string $k) => setting($k);
$demo = (int) ml_q('SELECT COUNT(*) FROM listings WHERE is_demo = 1')->fetchColumn();
?>
<div class="page-title">
  <div><h1><?= e(at("Settings")) ?></h1><p class="muted"><?= e(at("Your contact details, texts on the website and the exchange rate.")) ?></p></div>
</div>

<form method="post" action="<?= e(admin_url('settings')) ?>" enctype="multipart/form-data" class="settings">
  <nav class="section-nav" aria-label="<?= e(at('Settings')) ?>">
    <a href="#contact"><?= e(at("Contact")) ?></a>
    <a href="#currency"><?= e(at("Currency")) ?></a>
    <a href="#homepage"><?= e(at("Homepage")) ?></a>
    <a href="#general"><?= e(at("Name & texts")) ?></a>
    <a href="#social"><?= e(at('Social media')) ?></a>
  </nav>
  <?= csrf_field() ?>

  <section class="card" id="contact">
    <h2><?= e(at("Contact")) ?></h2>
    <div class="row2">
      <label class="f"><span><?= e(at("WhatsApp number *")) ?> <em><?= e(at("with country code, e.g. 62812 3456 7890")) ?></em></span><input type="text" name="whatsapp" value="<?= e($s('whatsapp')) ?>" required></label>
      <label class="f"><span><?= e(at("Phone shown on the site")) ?> <em><?= e(at("optional")) ?></em></span><input type="text" name="phone" value="<?= e($s('phone')) ?>"></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Email shown on the site")) ?> <em><?= e(at("optional")) ?></em></span><input type="text" name="email" value="<?= e($s('email')) ?>" placeholder="<?= e(at("info@mekarlombokproperty.com")) ?>"></label>
      <label class="f"><span><?= e(at("Address")) ?></span><input type="text" name="address" value="<?= e($s('address')) ?>"></label>
    </div>
    <div class="row3">
      <label class="f"><span><?= e(at("Opening hours (English)")) ?></span><input type="text" name="hours_en" value="<?= e($s('hours_en')) ?>"></label>
      <label class="f"><span><?= e(at("Opening hours (Indonesian)")) ?></span><input type="text" name="hours_id" value="<?= e($s('hours_id')) ?>"></label>
      <label class="f"><span><?= e(at("Office location on the map")) ?> <em><?= e(at("coordinates or address")) ?></em></span><input type="text" name="map_query" value="<?= e($s('map_query')) ?>" placeholder="-8.875468,116.177524"></label>
    </div>
    <label class="f"><span><?= e(at("Google Maps link")) ?> <em><?= e(at("for the “Open in Google Maps” button")) ?></em></span><input type="text" name="map_link" value="<?= e($s('map_link')) ?>" placeholder="https://maps.app.goo.gl/…"></label>
    <p class="hint"><?= e(at('Test it:')) ?> <a href="<?= e(wa_link('Test')) ?>" target="_blank"><?= e(at('open WhatsApp with this number')) ?></a>.</p>
  </section>

  <section class="card" id="currency">
    <h2><?= e(at("Currency")) ?></h2>
    <?php $liveRate = (float) $s('usd_rate_live'); $liveAt = $s('usd_rate_updated'); ?>
    <label class="toggle"><input type="checkbox" name="usd_auto" value="1"<?= usd_rate_auto() ? ' checked' : '' ?>><span></span><?= e(at('Update the exchange rate automatically')) ?></label>
    <?php if (usd_rate_auto() && $liveRate > 0): ?>
      <p class="rate-live"><span class="dot" aria-hidden="true"></span><?= e(at('Live rate: 1 USD = :rate IDR', [':rate' => admin_num($liveRate)])) ?> <span class="muted">· <?= e(at('updated :date', [':date' => admin_date($liveAt)])) ?></span></p>
    <?php elseif (usd_rate_auto()): ?>
      <p class="hint"><?= e(at('The live rate could not be reached yet. The manual rate below is used until it can.')) ?></p>
    <?php endif; ?>
    <label class="f f-narrow"><span><?= e(at('Manual rate')) ?>: 1 USD = … IDR <em><?= e(at('used when automatic is off or the live rate is unavailable')) ?></em></span><input type="text" inputmode="numeric" name="usd_rate" value="<?= e($s('usd_rate')) ?>"></label>
    <p class="hint"><?= e(at('The live rate is checked twice a day from public market data. All USD prices on the website are shown as approximate.')) ?></p>
  </section>

  <section class="card" id="homepage">
    <h2><?= e(at("Homepage")) ?></h2>
    <div class="hero-edit">
      <div class="hero-prev"><?php if ($s('hero_image')): ?><img src="<?= e(thumb_url($s('hero_image'))) ?>" alt=""><?php endif; ?></div>
      <label class="f"><span><?= e(at("Big background picture")) ?> <em><?= e(at("wide landscape photo, at least 1920 px")) ?></em></span><span class="file-pick"><input type="file" name="hero_upload" accept="image/*"><svg class="ic"><use href="#a-upload"/></svg><b><?= e(at("Choose a photo")) ?></b><small><?= e(at("or drop it here")) ?></small></span></label>
    </div>
    <div class="hero-edit">
      <div class="hero-prev"><?php if ($s('why_image')): ?><img src="<?= e(thumb_url($s('why_image'))) ?>" alt=""><?php endif; ?></div>
      <label class="f"><span><?= e(at("Second picture")) ?> <em><?= e(at("“Why us” section and About page")) ?></em></span><span class="file-pick"><input type="file" name="why_upload" accept="image/*"><svg class="ic"><use href="#a-upload"/></svg><b><?= e(at("Choose a photo")) ?></b><small><?= e(at("or drop it here")) ?></small></span></label>
    </div>
    <div class="hero-edit">
      <div class="hero-prev"><?php if ($s('cta_image')): ?><img src="<?= e(thumb_url($s('cta_image'))) ?>" alt=""><?php endif; ?></div>
      <label class="f"><span><?= e(at("Bottom banner picture")) ?> <em><?= e(at("a darker photo works best, white text goes on top")) ?></em></span><span class="file-pick"><input type="file" name="cta_upload" accept="image/*"><svg class="ic"><use href="#a-upload"/></svg><b><?= e(at("Choose a photo")) ?></b><small><?= e(at("or drop it here")) ?></small></span></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Headline (English)")) ?></span><input type="text" name="hero_title_en" value="<?= e($s('hero_title_en')) ?>"></label>
      <label class="f"><span><?= e(at("Headline (Indonesian)")) ?></span><input type="text" name="hero_title_id" value="<?= e($s('hero_title_id')) ?>"></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Sub-headline (English)")) ?></span><textarea name="hero_sub_en" rows="2"><?= e($s('hero_sub_en')) ?></textarea></label>
      <label class="f"><span><?= e(at("Sub-headline (Indonesian)")) ?></span><textarea name="hero_sub_id" rows="2"><?= e($s('hero_sub_id')) ?></textarea></label>
    </div>
  </section>

  <section class="card" id="general">
    <h2><?= e(at("Name & texts")) ?></h2>
    <label class="f"><span><?= e(at("Website name")) ?></span><input type="text" name="site_name" value="<?= e($s('site_name')) ?>"></label>
    <div class="row2">
      <label class="f"><span><?= e(at("Tagline (English)")) ?></span><input type="text" name="tagline_en" value="<?= e($s('tagline_en')) ?>"></label>
      <label class="f"><span><?= e(at("Tagline (Indonesian)")) ?></span><input type="text" name="tagline_id" value="<?= e($s('tagline_id')) ?>"></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("About page (English)")) ?> <em><?= e(at('empty line = new paragraph')) ?></em></span><textarea name="about_en" rows="10"><?= e($s('about_en')) ?></textarea></label>
      <label class="f"><span><?= e(at("About page (Indonesian)")) ?></span><textarea name="about_id" rows="10"><?= e($s('about_id')) ?></textarea></label>
    </div>
    <div class="row2">
      <label class="f"><span><?= e(at("Google description (English)")) ?> <em><?= e(at("about 150 characters")) ?></em></span><textarea name="meta_desc_en" rows="3" maxlength="300"><?= e($s('meta_desc_en')) ?></textarea></label>
      <label class="f"><span><?= e(at("Google description (Indonesian)")) ?></span><textarea name="meta_desc_id" rows="3" maxlength="300"><?= e($s('meta_desc_id')) ?></textarea></label>
    </div>
  </section>

  <section class="card" id="social">
    <h2><?= e(at('Social media')) ?> <span class="muted small"><?= e(at('optional, full links')) ?></span></h2>
    <div class="row2">
      <label class="f"><span>Instagram</span><input type="text" name="instagram" value="<?= e($s('instagram')) ?>" placeholder="https://instagram.com/…"></label>
      <label class="f"><span>Facebook</span><input type="text" name="facebook" value="<?= e($s('facebook')) ?>" placeholder="https://facebook.com/…"></label>
    </div>
    <div class="row2">
      <label class="f"><span>YouTube</span><input type="text" name="youtube" value="<?= e($s('youtube')) ?>"></label>
      <label class="f"><span>TikTok</span><input type="text" name="tiktok" value="<?= e($s('tiktok')) ?>"></label>
    </div>
  </section>

  <div class="savebar"><span></span><button class="btn btn-primary" type="submit"><?= e(at("Save settings")) ?></button></div>
</form>

<section class="card" id="demo">
  <h2><?= e(at("Demo listings")) ?></h2>
  <?php if ($demo): ?>
    <p><?= str_replace(':n', '<strong>' . $demo . '</strong>', e(at('There are :n demo listings with sample photos, so you can see how the website looks. Remove them once you have added your own listings. A demo listing that you edit and save becomes a normal listing and stays.'))) ?></p>
    <form method="post" action="<?= e(admin_url('demo/remove')) ?>" data-confirm="<?= e(at('Remove all :n demo listings and their photos?', [':n' => $demo])) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit"><?= e(at("Remove demo listings")) ?></button>
    </form>
  <?php else: ?>
    <p class="muted"><?= e(at('No demo listings left.')) ?> ✓</p>
  <?php endif; ?>
</section>
