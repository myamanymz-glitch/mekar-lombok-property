<?php
/** @var array $people */
$me = ml_admin_user();
$roleText = [
    'admin' => at('Can do everything: listings, areas, settings, deleting listings and adding or removing people.'),
    'editor' => at('Can add, edit and publish listings and upload photos. Cannot delete listings or change areas, settings or people.'),
];
?>
<div class="page-title">
  <div><h1><?= e(at('Users')) ?></h1><p class="muted"><?= e(at('Choose who can log in to this admin panel, and what they are allowed to do.')) ?></p></div>
</div>

<div class="role-guide">
  <?php foreach (ml_roles() as $rk => $rl): ?>
  <div class="role-card"><span class="pill role-<?= e($rk) ?>"><?= e(at($rl)) ?></span><p><?= e($roleText[$rk]) ?></p></div>
  <?php endforeach; ?>
</div>

<div class="card" id="add">
  <h2><?= e(at('Add a person')) ?></h2>
  <form method="post" action="<?= e(admin_url('users')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row3">
      <label class="f"><span><?= e(at('Username *')) ?></span><input type="text" name="username" required autocapitalize="none" spellcheck="false" placeholder="<?= e(at('e.g. dewi')) ?>"></label>
      <label class="f"><span><?= e(at('Starting password *')) ?></span>
        <span class="pw-row"><input type="text" name="password" required autocomplete="new-password" spellcheck="false" data-pw><button type="button" class="btn btn-ghost btn-sm" data-suggest-pw><?= e(at('Suggest')) ?></button></span>
      </label>
      <label class="f"><span><?= e(at('Role')) ?></span>
        <select name="role">
          <option value="editor" selected><?= e(at('Editor')) ?></option>
          <option value="admin"><?= e(at('Admin')) ?></option>
        </select>
      </label>
    </div>
    <p class="hint"><?= e(at('Send the username and password to them yourself, for example on WhatsApp. They can change the password under Account after logging in.')) ?></p>
    <button class="btn btn-primary" type="submit"><?= e(at('Add person')) ?></button>
  </form>
</div>

<h2 class="list-title"><?= e(at('People with access')) ?> <span class="muted small"><?= count($people) ?></span></h2>
<?php foreach ($people as $pp): $isMe = (int) $pp['id'] === (int) $me['id']; ?>
<details class="card person">
  <summary>
    <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($pp['username'], 0, 1))) ?></span>
    <span class="person-name"><strong><?= e($pp['username']) ?></strong><?php if ($isMe): ?> <span class="muted">(<?= e(at('you')) ?>)</span><?php endif; ?>
      <small class="muted"><?= $pp['created_at'] ? e(at('Added :date', [':date' => admin_date($pp['created_at'])])) : '' ?></small></span>
    <span class="pill role-<?= e($pp['role']) ?>"><?= e(at(ml_roles()[$pp['role']] ?? $pp['role'])) ?></span>
    <span class="edit-link"><?= e(at('Manage')) ?></span>
  </summary>
  <?php if ($isMe): ?>
    <p class="muted"><?= e(at('This is you. Change your own username or password under')) ?> <a href="<?= e(admin_url('account')) ?>"><?= e(at('Account')) ?></a>.</p>
  <?php else: ?>
  <div class="person-actions">
    <form method="post" action="<?= e(admin_url('users/' . $pp['id'] . '/role')) ?>">
      <?= csrf_field() ?>
      <label class="f"><span><?= e(at('Role')) ?></span>
        <span class="pw-row"><select name="role"><?php foreach (ml_roles() as $rk => $rl): ?><option value="<?= e($rk) ?>"<?= $pp['role'] === $rk ? ' selected' : '' ?>><?= e(at($rl)) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm" type="submit"><?= e(at('Save')) ?></button></span>
      </label>
    </form>
    <form method="post" action="<?= e(admin_url('users/' . $pp['id'] . '/password')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <label class="f"><span><?= e(at('Set a new password')) ?> <em><?= e(at('if they forgot it')) ?></em></span>
        <span class="pw-row"><input type="text" name="password" required autocomplete="new-password" spellcheck="false" data-pw><button type="button" class="btn btn-ghost btn-sm" data-suggest-pw><?= e(at('Suggest')) ?></button><button class="btn btn-ghost btn-sm" type="submit"><?= e(at('Save')) ?></button></span>
      </label>
    </form>
    <form method="post" action="<?= e(admin_url('users/' . $pp['id'] . '/remove')) ?>" data-confirm="<?= e(at('Remove :name? They will no longer be able to log in. Their listings stay.', [':name' => $pp['username']])) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-danger-ghost btn-sm" type="submit"><?= e(at('Remove access')) ?></button>
    </form>
  </div>
  <?php endif; ?>
</details>
<?php endforeach; ?>
