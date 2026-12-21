<div class="auth">
  <svg class="mark mark-lg"><use href="#a-bloom"/></svg>
  <h1><?= e(setting('site_name')) ?></h1>
  <p class="muted"><?= e(at("Log in to manage your listings.")) ?></p>
  <form method="post" action="<?= e(admin_url('login')) ?>" class="card">
    <?= csrf_field() ?>
    <label class="f"><span><?= e(at("Username")) ?></span><input type="text" name="username" required autofocus autocomplete="username"></label>
    <label class="f"><span><?= e(at("Password")) ?></span><input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block" type="submit"><?= e(at("Log in")) ?></button>
  </form>
  <p class="small muted"><a href="<?= e(url('', [], ml_admin_lang())) ?>"><?= e(at("← Back to the website")) ?></a></p>
</div>
