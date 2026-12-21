<div class="auth">
  <svg class="mark mark-lg"><use href="#a-bloom"/></svg>
  <h1><?= e(at("Welcome")) ?></h1>
  <p class="muted"><?= e(at('Create the login for your admin panel. Choose any username and password; there are no rules. Write them down somewhere safe.')) ?></p>
  <form method="post" action="<?= e(admin_url('setup')) ?>" class="card">
    <?= csrf_field() ?>
    <label class="f"><span><?= e(at("Username")) ?></span><input type="text" name="username" required autofocus autocomplete="username"></label>
    <label class="f"><span><?= e(at("Password")) ?></span><input type="password" name="password" required autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block" type="submit"><?= e(at("Create login")) ?></button>
  </form>
</div>
