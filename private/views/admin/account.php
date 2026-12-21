<?php $u = ml_admin_user(); ?>
<div class="page-title"><div><h1><?= e(at("Account")) ?></h1><p class="muted"><?= e(at("Change your username or password.")) ?></p></div></div>
<form method="post" action="<?= e(admin_url('account')) ?>" class="card f-narrow-card">
  <?= csrf_field() ?>
  <label class="f"><span><?= e(at("Username")) ?></span><input type="text" name="username" value="<?= e($u['username']) ?>" required autocomplete="username"></label>
  <label class="f"><span><?= e(at("New password")) ?> <em><?= e(at("leave empty to keep the current one")) ?></em></span><input type="password" name="password" autocomplete="new-password"></label>
  <label class="f"><span><?= e(at("Current password *")) ?></span><input type="password" name="current" required autocomplete="current-password"></label>
  <button class="btn btn-primary" type="submit"><?= e(at("Save")) ?></button>
</form>
