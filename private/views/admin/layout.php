<?php
/** @var string $content @var string $title @var string $view @var ?array $user */
$flash = ml_flash();
$siteName = setting('site_name', 'Mekar Lombok Property');
$menu = [
    ['dashboard', admin_url(), at('Dashboard'), 'grid'],
    ['listings', admin_url('listings'), at('Listings'), 'home'],
    ['new', admin_url('listings/new'), at('Add listing'), 'plus'],
    ['areas', admin_url('areas'), at('Areas'), 'pin'],
    ['settings', admin_url('settings'), at('Settings'), 'cog'],
    ['scripts', admin_url('scripts'), at('Scripts'), 'code'],
    ['users', admin_url('users'), at('Users'), 'users'],
    ['account', admin_url('account'), at('Account'), 'user'],
];
if ($user && ($user['role'] ?? 'admin') !== 'admin') {
    $menu = array_values(array_filter($menu, fn($m) => !in_array($m[0], ['areas', 'settings', 'scripts', 'users'], true)));
}
$al = ml_admin_lang();
$langSwitch = '<div class="lang-switch" role="group" aria-label="' . e(at('Language')) . '">'
    . '<a href="' . e(admin_url('lang/en')) . '"' . ($al === 'en' ? ' class="on" aria-current="true"' : '') . ' lang="en">EN</a>'
    . '<a href="' . e(admin_url('lang/id')) . '"' . ($al === 'id' ? ' class="on" aria-current="true"' : '') . ' lang="id">ID</a></div>';
$current = match ($view) {
    'edit' => (str_ends_with((string) ($GLOBALS['ml_route_path'] ?? ''), 'new') ? 'new' : 'listings'),
    default => $view,
};
?><!doctype html>
<html lang="<?= e(ml_admin_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · <?= e(at('Admin')) ?> · <?= e($siteName) ?></title>
<link rel="icon" href="<?= e(ml_base()) ?>/favicon.svg" type="image/svg+xml">
<link rel="preload" href="<?= e(ml_base()) ?>/assets/fonts/instrument-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(ml_base()) ?>/assets/fonts/newsreader-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin<?= $user ? '' : ' admin-guest' ?>">
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
  <symbol id="a-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
  <symbol id="a-home" viewBox="0 0 24 24"><path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/></symbol>
  <symbol id="a-plus" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></symbol>
  <symbol id="a-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></symbol>
  <symbol id="a-cog" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></symbol>
  <symbol id="a-code" viewBox="0 0 24 24"><path d="m8 7-5 5 5 5M16 7l5 5-5 5M13.5 4l-3 16"/></symbol>
  <symbol id="a-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/></symbol>
  <symbol id="a-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
  <symbol id="a-out" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></symbol>
  <symbol id="a-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="a-star" viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/></symbol>
  <symbol id="a-copy" viewBox="0 0 24 24"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></symbol>
  <symbol id="a-trash" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></symbol>
  <symbol id="a-edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/></symbol>
  <symbol id="a-upload" viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/></symbol>
  <symbol id="a-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  <symbol id="a-bloom" viewBox="0 0 32 32"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5.5 29.5V14.5a10.5 10.5 0 0 1 21 0v15"/><path d="M3 29.5h26"/><path d="M9.5 25.5 13.6 17.6l2.4 4 2.4-4 4.1 7.9"/></g><circle cx="16" cy="11.2" r="1.9" fill="#B38B4D"/></symbol>
</svg>

<?php if ($user): ?>
<aside class="side" id="side">
  <a class="side-brand" href="<?= e(admin_url()) ?>"><svg class="mark"><use href="#a-bloom"/></svg><span><?= e($siteName) ?><small><?= e(at('Admin')) ?></small></span></a>
  <nav>
    <?php foreach ($menu as [$key, $href, $label, $ic]): ?>
      <a href="<?= e($href) ?>" class="<?= $current === $key ? 'on' : '' ?>"><svg class="ic"><use href="#a-<?= $ic ?>"/></svg><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <?= $langSwitch ?>
    <a href="<?= e(url('', [], $al)) ?>" target="_blank"><svg class="ic"><use href="#a-eye"/></svg><?= e(at('View website')) ?></a>
    <a href="<?= e(admin_url('logout')) ?>"><svg class="ic"><use href="#a-out"/></svg><?= e(at('Log out')) ?> (<?= e($user['username']) ?><?= ($user['role'] ?? 'admin') === 'editor' ? ' · ' . e(at('Editor')) : '' ?>)</a>
  </div>
</aside>
<header class="topbar">
  <button type="button" class="icon-btn" id="sideBtn" aria-label="<?= e(at('Menu')) ?>"><svg class="ic"><use href="#a-menu"/></svg></button>
  <strong><?= e($title) ?></strong>
  <?= $langSwitch ?>
  <a class="btn btn-sm btn-primary" href="<?= e(admin_url('listings/new')) ?>"><?= e(at('+ Add')) ?></a>
</header>
<?php endif; ?>

<main class="<?= $user ? 'main' : 'guest' ?>">
  <?php if (!$user): ?><div class="guest-lang"><?= $langSwitch ?></div><?php endif; ?>
  <?php if ($flash): ?><div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<script>window.ML = { csrf: <?= json_encode(csrf_token()) ?>, base: <?= json_encode(ml_base()) ?>, usdRate: <?= json_encode(usd_rate()) ?>, lang: <?= json_encode(ml_admin_lang()) ?>, i18n: <?= json_encode(ml_admin_js_strings(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?> };</script>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
