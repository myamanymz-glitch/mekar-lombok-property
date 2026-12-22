<?php
declare(strict_types=1);

const ML_SESSION = 'mlp_admin';

function ml_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = str_starts_with(ml_origin(), 'https://');
    session_name(ML_SESSION);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (ml_base() ?: '') . '/',
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    $dir = ML_STORAGE . '/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
    }
    ini_set('session.gc_maxlifetime', '43200');
    ini_set('session.use_strict_mode', '1'); // never accept a session id the browser made up
    session_start();
}

/** True when an admin is logged in (only opens the session if the cookie exists). */
function ml_admin_peek(): bool
{
    if (empty($_COOKIE[ML_SESSION])) {
        return false;
    }
    ml_session_start();
    return !empty($_SESSION['admin_id']);
}

function ml_admin_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $cache = [];
    $id = (int) $_SESSION['admin_id'];
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = ml_q('SELECT id, username, role FROM admins WHERE id = ?', [$id])->fetch() ?: null;
    }
    return $cache[$id];
}

function ml_flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => at($msg), 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function ml_admin_render(string $view, array $vars = [], string $title = ''): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    $content = ml_view('admin/' . $view, $vars);
    echo ml_view('admin/layout', ['content' => $content, 'title' => at($title), 'view' => $view, 'user' => ml_admin_user()]);
}

function ml_json($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

/**
 * Clears SiteGround's Dynamic Cache for this site (a PURGE request to the local
 * cache server, the way SiteGround's own optimizer does it). Elsewhere it does nothing.
 */
function ml_purge_page_cache(): void
{
    $host = preg_replace('/^www\./', '', (string) parse_url(ml_origin(), PHP_URL_HOST));
    if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
        return;
    }
    $fp = @fsockopen('127.0.0.1', 80, $errno, $errstr, 2);
    if (!$fp) {
        return;
    }
    stream_set_timeout($fp, 3);
    fwrite($fp, "PURGE /(.*) HTTP/1.0\r\nHost: {$host}\r\nConnection: Close\r\n\r\n");
    fgets($fp);
    fclose($fp);
}

function ml_admin_route(string $sub): void
{
    ml_set_lang('en');
    $GLOBALS['ml_admin_lang'] = ($_COOKIE['mlp_admin_lang'] ?? '') === 'id' ? 'id' : 'en';
    if (preg_match('#^lang/(en|id)$#', $sub, $m)) {
        setcookie('mlp_admin_lang', $m[1], [
            'expires' => time() + 31536000,
            'path' => (ml_base() ?: '') . '/',
            'secure' => str_starts_with(ml_origin(), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $refPath = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
        $back = str_starts_with($refPath, ml_base() . '/admin') && !str_contains($refPath, '/admin/lang/') ? $refPath : admin_url();
        $refQuery = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
        ml_redirect($back . ($refQuery !== '' && $back === $refPath ? '?' . $refQuery : ''));
    }
    ml_session_start();
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $hasAdmin = (int) ml_q('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;

    if ($isPost && csrf_ok()) {
        // After any admin change, clear the host's page cache so the public site shows it at once.
        register_shutdown_function('ml_purge_page_cache');
    }

    if ($isPost && !csrf_ok()) {
        if (str_starts_with($sub, 'photos/')) {
            ml_json(['error' => at('Your session expired. Reload the page.')], 403);
        }
        ml_flash('Your session expired. Please try again.', 'err');
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $refPath = (string) parse_url($ref, PHP_URL_PATH);
        ml_redirect(str_starts_with($refPath, ml_base() . '/admin') ? $refPath : admin_url());
    }

    // First run: create the login
    if (!$hasAdmin) {
        if ($isPost && $sub === 'setup') {
            $u = p('username');
            $pw = (string) ($_POST['password'] ?? '');
            if ($u === '' || $pw === '') {
                ml_flash('Please enter a username and a password.', 'err');
                ml_redirect(admin_url());
            }
            ml_q("INSERT INTO admins (username, pass, role, created_at) VALUES (?, ?, 'admin', ?)", [$u, password_hash($pw, PASSWORD_DEFAULT), now()]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) ml_db()->lastInsertId();
            ml_flash('Welcome! Your login is ready.');
            ml_redirect(admin_url());
        }
        ml_admin_render('setup', [], 'Create your login');
        return;
    }

    if ($sub === 'login') {
        if ($isPost) {
            ml_admin_login();
        }
        if (!empty($_SESSION['admin_id'])) {
            ml_redirect(admin_url());
        }
        ml_admin_render('login', [], 'Log in');
        return;
    }

    if (empty($_SESSION['admin_id']) || !ml_admin_user()) {
        unset($_SESSION['admin_id']);
        if ($isPost && str_starts_with($sub, 'photos/')) {
            ml_json(['error' => at('You are logged out. Log in again.')], 401);
        }
        ml_redirect(admin_url('login'));
    }

    if ($sub === 'logout') {
        $_SESSION = [];
        session_destroy();
        ml_redirect(admin_url('login'));
    }

    // Clean up photos uploaded to a listing form that was never saved
    if (random_int(1, 20) === 1) {
        foreach (ml_q("SELECT id, file FROM photos WHERE listing_id IS NULL AND created_at < ?", [date('Y-m-d H:i:s', time() - 86400)])->fetchAll() as $ph) {
            ml_delete_image($ph['file']);
            ml_q('DELETE FROM photos WHERE id = ?', [$ph['id']]);
        }
    }

    // Pages and actions only admins may use
    if (!ml_admin_is_admin() && (
        in_array($sub, ['areas', 'settings', 'scripts', 'demo/remove', 'users'], true)
        || str_starts_with($sub, 'users/')
        || preg_match('~^listings/\d+/delete$~', $sub)
    )) {
        if ($isPost) {
            ml_flash('Only an admin can do that.', 'err');
            ml_redirect(admin_url());
        }
        http_response_code(403);
        ml_admin_render('forbidden', [], 'Admins only');
        return;
    }

    if ($sub === '' || $sub === 'dashboard') {
        ml_admin_dashboard();
        return;
    }
    if ($sub === 'listings') {
        ml_admin_listings();
        return;
    }
    if ($sub === 'listings/new') {
        ml_admin_edit(null);
        return;
    }
    if (preg_match('~^listings/(\d+)$~', $sub, $m)) {
        if ($isPost) {
            ml_admin_save((int) $m[1]);
        }
        $l = ml_listing_by_id((int) $m[1]);
        if (!$l) {
            ml_flash('That listing no longer exists.', 'err');
            ml_redirect(admin_url('listings'));
        }
        ml_admin_edit($l);
        return;
    }
    if ($sub === 'listings/save' && $isPost) {
        ml_admin_save(0);
    }
    if (preg_match('~^listings/(\d+)/(delete|duplicate|feature|publish)$~', $sub, $m) && $isPost) {
        ml_admin_listing_action((int) $m[1], $m[2]);
    }
    if ($sub === 'photos/upload' && $isPost) {
        ml_admin_photo_upload();
    }
    if ($sub === 'photos/delete' && $isPost) {
        ml_admin_photo_delete();
    }
    if ($sub === 'areas') {
        if ($isPost) {
            ml_admin_areas_save();
        }
        ml_admin_render('areas', ['areas' => ml_areas(true)], 'Areas');
        return;
    }
    if ($sub === 'settings') {
        if ($isPost) {
            ml_admin_settings_save();
        }
        ml_admin_render('settings', [], 'Settings');
        return;
    }
    if ($sub === 'scripts') {
        if ($isPost) {
            ml_admin_scripts_save();
        }
        ml_admin_render('scripts', [], 'Scripts');
        return;
    }
    if ($sub === 'demo/remove' && $isPost) {
        $ids = ml_q('SELECT id FROM listings WHERE is_demo = 1')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            ml_delete_listing((int) $id);
        }
        ml_flash(at(':n demo listings removed.', [':n' => count($ids)]));
        ml_redirect(admin_url('settings'));
    }
    if ($sub === 'users') {
        if ($isPost) {
            ml_admin_user_add();
        }
        ml_admin_render('users', ['people' => ml_q('SELECT id, username, role, created_at FROM admins ORDER BY (role = \'admin\') DESC, username COLLATE NOCASE')->fetchAll()], 'Users');
        return;
    }
    if (preg_match('~^users/(\d+)/(role|password|remove)$~', $sub, $m) && $isPost) {
        ml_admin_user_action((int) $m[1], $m[2]);
    }
    if ($sub === 'account') {
        if ($isPost) {
            ml_admin_account_save();
        }
        ml_admin_render('account', [], 'Account');
        return;
    }

    http_response_code(404);
    ml_admin_render('notfound', [], 'Not found');
}

/** Minimum password rule, used wherever a password is set. */
function ml_pw_ok(string $pw): bool
{
    return mb_strlen($pw) >= 8;
}

function ml_admin_login(): void
{
    $ip = client_ip();
    $userKey = 'u:' . mb_substr(mb_strtolower(p('username')), 0, 40);
    $now = time();
    ml_q('DELETE FROM login_fails WHERE at < ?', [$now - 900]);
    // Count this attempt before checking the password, so many parallel guesses are all counted.
    // Limits per 15 minutes: 10 per visitor, 20 per username (stops guessing from many addresses).
    ml_q('INSERT INTO login_fails (ip, at) VALUES (?, ?), (?, ?)', [$ip, $now, $userKey, $now]);
    $byIp = (int) ml_q('SELECT COUNT(*) FROM login_fails WHERE ip = ?', [$ip])->fetchColumn();
    $byUser = (int) ml_q('SELECT COUNT(*) FROM login_fails WHERE ip = ?', [$userKey])->fetchColumn();
    if ($byIp > 10 || $byUser > 20) {
        ml_flash('Too many attempts. Please wait 15 minutes and try again.', 'err');
        ml_redirect(admin_url('login'));
    }
    $u = ml_q('SELECT * FROM admins WHERE username = ?', [p('username')])->fetch();
    // Check against a dummy hash when the username does not exist, so the answer takes the same time
    $hash = $u['pass'] ?? '$2y$10$h7RCtkbqU9t4gRnU4kpFEeFJrWJm3QTx2E0sVWl1WcCkY3Ow8jyZu';
    if (password_verify((string) ($_POST['password'] ?? ''), $hash) && $u) {
        ml_q('DELETE FROM login_fails WHERE ip IN (?, ?)', [$ip, $userKey]);
        session_regenerate_id(true);
        unset($_SESSION['csrf']); // fresh form token after login
        $_SESSION['admin_id'] = (int) $u['id'];
        ml_redirect(admin_url());
    }
    usleep(600000);
    ml_flash('Wrong username or password.', 'err');
    ml_redirect(admin_url('login'));
}

function ml_admin_dashboard(): void
{
    $stats = ml_q("SELECT
        SUM(published = 1 AND availability <> 'sold') AS live,
        SUM(published = 0) AS drafts,
        SUM(availability = 'sold') AS sold,
        SUM(type = 'land' AND published = 1) AS land,
        SUM(views) AS views,
        SUM(is_demo) AS demo
        FROM listings")->fetch();
    $top = ml_listings_where('1 = 1', [], 'l.views DESC', 5);
    $recent = ml_listings_where('1 = 1', [], 'l.updated_at DESC', 5);
    ml_admin_render('dashboard', compact('stats', 'top', 'recent'), 'Dashboard');
}

function ml_admin_listings(): void
{
    $w = ['1 = 1'];
    $p = [];
    $q = g('q');
    if ($q !== '') {
        $w[] = '(l.title_en LIKE ? OR l.ref LIKE ? OR a.name LIKE ?)';
        array_push($p, "%$q%", "%$q%", "%$q%");
    }
    $status = g('status');
    if ($status === 'live') {
        $w[] = "l.published = 1 AND l.availability <> 'sold'";
    } elseif ($status === 'draft') {
        $w[] = 'l.published = 0';
    } elseif ($status === 'sold') {
        $w[] = "l.availability = 'sold'";
    } elseif ($status === 'featured') {
        $w[] = 'l.featured = 1';
    }
    $type = g('type');
    if (isset(ml_types()[$type])) {
        $w[] = 'l.type = ?';
        $p[] = $type;
    }
    $rows = ml_listings_where(implode(' AND ', $w), $p, 'l.updated_at DESC', 500);
    ml_admin_render('listings', compact('rows', 'q', 'status', 'type'), 'Listings');
}

function ml_admin_edit(?array $l): void
{
    $photos = $l ? ml_photos((int) $l['id']) : [];
    $token = bin2hex(random_bytes(8));
    ml_admin_render('edit', ['l' => $l, 'photos' => $photos, 'token' => $token, 'areas' => ml_areas()], $l ? 'Edit listing' : 'Add listing');
}

function ml_num(?string $s, bool $float = false)
{
    $s = trim((string) $s);
    if ($s === '') {
        return null;
    }
    if ($float) {
        $s = str_replace(',', '.', preg_replace('/[^\d,.]/', '', $s));
        return is_numeric($s) ? (float) $s : null;
    }
    $d = preg_replace('/\D+/', '', $s);
    return $d === '' ? null : (int) $d;
}

function ml_admin_save(int $id): void
{
    $existing = $id ? ml_listing_by_id($id) : null;
    if ($id && !$existing) {
        ml_redirect(admin_url('listings'));
    }
    $title = p('title_en');
    if ($title === '') {
        ml_flash('Please enter an English title.', 'err');
        ml_redirect($id ? admin_url('listings/' . $id) : admin_url('listings/new'));
    }
    $pick = fn(string $k, array $map, string $def) => isset($map[p($k)]) ? p($k) : $def;

    $type = $pick('type', ml_types(), 'villa');
    $unitFactor = ['m2' => 1, 'are' => 100, 'ha' => 10000][p('land_unit')] ?? 100;
    $land = ml_num(p('land_size'), true);
    $landM2 = $land !== null ? $land * $unitFactor : null;
    $price = (int) (ml_num(p('price')) ?? 0);
    $unit = $pick('price_unit', ml_price_units(), 'total');
    $years = ml_num(p('lease_years'));
    $feat = array_values(array_intersect(array_keys(ml_features()), (array) ($_POST['features'] ?? [])));
    $areaId = (int) p('area_id');
    $lat = is_numeric(p('lat')) ? (float) p('lat') : null;
    $lng = is_numeric(p('lng')) ? (float) p('lng') : null;

    $data = [
        'published' => p('published') === '1' ? 1 : 0,
        'availability' => $pick('availability', ml_availabilities(), 'available'),
        'offer' => $pick('offer', ml_offers(), 'sale'),
        'type' => $type,
        'area_id' => $areaId ?: null,
        'address' => p('address'),
        'lat' => $lat,
        'lng' => $lng,
        'title_en' => $title,
        'title_id' => p('title_id'),
        'summary_en' => p('summary_en'),
        'summary_id' => p('summary_id'),
        'desc_en' => p('desc_en'),
        'desc_id' => p('desc_id'),
        'price' => $price,
        'price_unit' => $unit,
        'price_total' => ml_price_total($price, $unit, $landM2, $years),
        'tenure' => $pick('tenure', ml_tenures(), 'freehold'),
        'lease_years' => $years,
        'certificate' => $pick('certificate', ml_certificates(), ''),
        'zoning' => $pick('zoning', ml_zonings(), ''),
        'land_m2' => $landM2,
        'building_m2' => $type === 'land' ? null : ml_num(p('building_m2'), true),
        'bedrooms' => $type === 'land' ? null : ml_num(p('bedrooms')),
        'bathrooms' => $type === 'land' ? null : ml_num(p('bathrooms')),
        'year_built' => $type === 'land' ? null : ml_num(p('year_built')),
        'features' => implode(',', $feat),
        'featured' => p('featured') === '1' ? 1 : 0,
        'updated_at' => now(),
    ];

    $slugIn = slugify(p('slug') !== '' ? p('slug') : $title);
    $data['slug'] = ml_unique_slug($slugIn, $id);

    if ($id) {
        $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        ml_q("UPDATE listings SET $sets, is_demo = 0 WHERE id = ?", [...array_values($data), $id]);
    } else {
        $data['ref'] = ml_next_ref();
        $data['created_at'] = now();
        $cols = implode(', ', array_keys($data));
        $qs = implode(', ', array_fill(0, count($data), '?'));
        ml_q("INSERT INTO listings ($cols) VALUES ($qs)", array_values($data));
        $id = (int) ml_db()->lastInsertId();
    }

    // Attach photos uploaded on this form, then apply the order
    $token = p('photo_token');
    if ($token !== '') {
        ml_q('UPDATE photos SET listing_id = ?, token = \'\' WHERE listing_id IS NULL AND token = ?', [$id, $token]);
    }
    $order = array_filter(array_map('intval', explode(',', p('photo_order'))));
    $pos = 0;
    foreach ($order as $pid) {
        ml_q('UPDATE photos SET position = ? WHERE id = ? AND listing_id = ?', [$pos++, $pid, $id]);
    }

    ml_flash($existing ? 'Listing saved.' : 'Listing created.');
    ml_redirect(admin_url('listings/' . $id));
}

function ml_admin_listing_action(int $id, string $action): void
{
    $l = ml_listing_by_id($id);
    if (!$l) {
        ml_redirect(admin_url('listings'));
    }
    $back = p('back') !== '' && str_starts_with(p('back'), ml_base() . '/admin') ? p('back') : admin_url('listings');
    switch ($action) {
        case 'delete':
            ml_delete_listing($id);
            ml_flash(at('Listing ":title" deleted.', [':title' => $l['title_en']]));
            ml_redirect(admin_url('listings'));
        case 'feature':
            ml_q('UPDATE listings SET featured = 1 - featured WHERE id = ?', [$id]);
            ml_redirect($back);
        case 'publish':
            ml_q('UPDATE listings SET published = 1 - published, updated_at = ? WHERE id = ?', [now(), $id]);
            ml_redirect($back);
        case 'duplicate':
            $copy = ml_q('SELECT * FROM listings WHERE id = ?', [$id])->fetch();
            unset($copy['id']);
            $copy['ref'] = ml_next_ref();
            $copy['title_en'] = $copy['title_en'] . ' (copy)';
            $copy['slug'] = ml_unique_slug($copy['title_en']);
            $copy['published'] = 0;
            $copy['featured'] = 0;
            $copy['is_demo'] = 0;
            $copy['views'] = 0;
            $copy['created_at'] = $copy['updated_at'] = now();
            $cols = implode(', ', array_keys($copy));
            ml_q("INSERT INTO listings ($cols) VALUES (" . implode(', ', array_fill(0, count($copy), '?')) . ')', array_values($copy));
            $newId = (int) ml_db()->lastInsertId();
            foreach (ml_photos($id) as $ph) {
                $src = ML_PUBLIC . '/uploads/' . $ph['file'];
                if (is_file($src)) {
                    $new = 'listings/' . date('ymd') . '-' . bin2hex(random_bytes(5)) . '.jpg';
                    @copy($src, ML_PUBLIC . '/uploads/' . $new);
                    @copy(ML_PUBLIC . '/uploads/' . ml_thumb_name($ph['file']), ML_PUBLIC . '/uploads/' . ml_thumb_name($new));
                    ml_q('INSERT INTO photos (listing_id, file, position, created_at) VALUES (?, ?, ?, ?)', [$newId, $new, $ph['position'], now()]);
                }
            }
            ml_flash('Copy created as a draft. Edit it and publish when ready.');
            ml_redirect(admin_url('listings/' . $newId));
    }
}

function ml_admin_photo_upload(): void
{
    $f = $_FILES['photo'] ?? null;
    if (!$f || !is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
        $err = (int) ($f['error'] ?? 4);
        ml_json(['error' => $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE ? at('This photo is too large for the server.') : at('Upload failed.')], 400);
    }
    $file = ml_save_image($f['tmp_name']);
    if (!$file) {
        ml_json(['error' => at('This file is not a supported image (use JPG, PNG or WEBP).')], 400);
    }
    $listingId = (int) p('listing_id');
    if ($listingId && !ml_listing_by_id($listingId)) {
        $listingId = 0;
    }
    $pos = $listingId ? (int) ml_q('SELECT COALESCE(MAX(position), -1) + 1 FROM photos WHERE listing_id = ?', [$listingId])->fetchColumn() : 999;
    ml_q('INSERT INTO photos (listing_id, token, file, position, created_at) VALUES (?, ?, ?, ?, ?)', [
        $listingId ?: null, $listingId ? '' : substr(p('token'), 0, 32), $file, $pos, now(),
    ]);
    ml_json(['id' => (int) ml_db()->lastInsertId(), 'thumb' => thumb_url($file)]);
}

function ml_admin_photo_delete(): void
{
    $ph = ml_q('SELECT * FROM photos WHERE id = ?', [(int) p('id')])->fetch();
    if ($ph) {
        ml_delete_image($ph['file']);
        ml_q('DELETE FROM photos WHERE id = ?', [$ph['id']]);
    }
    ml_json(['ok' => true]);
}

function ml_admin_areas_save(): void
{
    $action = p('action');
    $id = (int) p('id');
    if ($action === 'delete' && $id) {
        ml_delete_image((string) ml_q('SELECT image FROM areas WHERE id = ?', [$id])->fetchColumn());
        ml_q('UPDATE listings SET area_id = NULL WHERE area_id = ?', [$id]);
        ml_q('DELETE FROM areas WHERE id = ?', [$id]);
        ml_flash('Area deleted. Its listings now have no area.');
        ml_redirect(admin_url('areas'));
    }
    $name = p('name');
    if ($name === '') {
        ml_flash('Please enter the area name.', 'err');
        ml_redirect(admin_url('areas'));
    }
    $slug = slugify($name);
    $i = 2;
    while ((int) ml_q('SELECT COUNT(*) FROM areas WHERE slug = ? AND id <> ?', [$slug, $id])->fetchColumn()) {
        $slug = slugify($name) . '-' . $i++;
    }
    $vals = [$name, $slug, p('region'), p('intro_en'), p('intro_id'), (int) p('sort')];
    if ($id) {
        ml_q('UPDATE areas SET name = ?, slug = ?, region = ?, intro_en = ?, intro_id = ?, sort = ? WHERE id = ?', [...$vals, $id]);
        ml_flash('Area saved.');
    } else {
        ml_q('INSERT INTO areas (name, slug, region, intro_en, intro_id, sort) VALUES (?, ?, ?, ?, ?, ?)', $vals);
        $id = (int) ml_db()->lastInsertId();
        ml_flash('Area added.');
    }
    $f = $_FILES['image_upload'] ?? null;
    if ($id && is_array($f) && ($f['error'] ?? 4) === UPLOAD_ERR_OK) {
        $file = ml_save_image($f['tmp_name'], 'areas', 1600);
        if ($file) {
            ml_delete_image((string) ml_q('SELECT image FROM areas WHERE id = ?', [$id])->fetchColumn());
            ml_q('UPDATE areas SET image = ? WHERE id = ?', [$file, $id]);
        } else {
            ml_flash('The area photo is not a supported image.', 'err');
        }
    }
    ml_redirect(admin_url('areas'));
}

function ml_settings_fields(): array
{
    return [
        'site_name', 'tagline_en', 'tagline_id', 'whatsapp', 'phone', 'email', 'address', 'hours_en', 'hours_id', 'map_query', 'map_link',
        'usd_rate', 'hero_title_en', 'hero_title_id', 'hero_sub_en', 'hero_sub_id', 'about_en', 'about_id',
        'meta_desc_en', 'meta_desc_id', 'instagram', 'facebook', 'youtube', 'tiktok',
    ];
}

function ml_admin_settings_save(): void
{
    $wasAuto = usd_rate_auto();
    ml_set_setting('usd_auto', !empty($_POST['usd_auto']) ? '1' : '0');
    ml_settings(true);
    if (!$wasAuto && usd_rate_auto()) {
        usd_rate_refresh(true);
    }
    foreach (ml_settings_fields() as $k) {
        if (array_key_exists($k, $_POST)) {
            $v = p($k);
            if ($k === 'whatsapp') {
                $v = preg_replace('/\D+/', '', $v);
                if (str_starts_with($v, '0')) {
                    $v = '62' . substr($v, 1); // 0812... -> 62812...
                }
            }
            if ($k === 'usd_rate') {
                $v = (string) (ml_num($v) ?: 16500);
            }
            ml_set_setting($k, $v);
        }
    }
    // Homepage pictures: big hero, "why us" / About picture, bottom banner
    foreach (['hero_upload' => 'hero_image', 'why_upload' => 'why_image', 'cta_upload' => 'cta_image'] as $field => $key) {
        $f = $_FILES[$field] ?? null;
        if (!$f || !is_array($f) || ($f['error'] ?? 4) !== UPLOAD_ERR_OK) {
            continue;
        }
        $file = ml_save_image($f['tmp_name'], 'site', 2200);
        if (!$file) {
            ml_flash('The hero picture is not a supported image.', 'err');
            ml_redirect(admin_url('settings'));
        }
        $old = setting($key);
        // The old picture may still be used by another slot (they all started as the hero picture)
        if ($old !== '' && !in_array($old, array_map('setting', array_diff(['hero_image', 'why_image', 'cta_image'], [$key])), true)) {
            ml_delete_image($old);
        }
        ml_set_setting($key, $file);
    }
    ml_flash('Settings saved.');
    ml_redirect(admin_url('settings') . (p('tab') !== '' ? '#' . preg_replace('/[^a-z]/', '', p('tab')) : ''));
}

function ml_admin_scripts_save(): void
{
    ml_set_setting('scripts_on', !empty($_POST['scripts_on']) ? '1' : '0');
    foreach (['code_head', 'code_body', 'code_footer'] as $k) {
        $v = str_replace("\r\n", "\n", trim((string) ($_POST[$k] ?? '')));
        if (strlen($v) > 100000) {
            ml_flash('That code is too long (max. 100 KB per box).', 'err');
            ml_redirect(admin_url('scripts'));
        }
        ml_set_setting($k, $v);
    }
    ml_flash('Scripts saved. Check the website to make sure everything still works.');
    ml_redirect(admin_url('scripts'));
}

function ml_admin_account_save(): void
{
    $u = ml_admin_user();
    $cur = (string) ($_POST['current'] ?? '');
    $row = ml_q('SELECT * FROM admins WHERE id = ?', [$u['id']])->fetch();
    if (!password_verify($cur, $row['pass'])) {
        ml_flash('Your current password is not correct.', 'err');
        ml_redirect(admin_url('account'));
    }
    $name = p('username');
    $new = (string) ($_POST['password'] ?? '');
    if ($name === '') {
        ml_flash('The username cannot be empty.', 'err');
        ml_redirect(admin_url('account'));
    }
    if (ml_username_taken($name, (int) $u['id'])) {
        ml_flash('That username is already used by someone else.', 'err');
        ml_redirect(admin_url('account'));
    }
    ml_q('UPDATE admins SET username = ? WHERE id = ?', [$name, $u['id']]);
    if ($new !== '') {
        ml_q('UPDATE admins SET pass = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
    }
    ml_flash('Login details updated.');
    ml_redirect(admin_url('account'));
}


/* ---------- People: admins and editors ---------- */

function ml_roles(): array
{
    return ['admin' => 'Admin', 'editor' => 'Editor'];
}

function ml_admin_is_admin(): bool
{
    $u = ml_admin_user();
    return $u !== null && ($u['role'] ?? 'admin') === 'admin';
}

function ml_username_taken(string $name, int $exceptId = 0): bool
{
    return (bool) ml_q('SELECT 1 FROM admins WHERE username = ? COLLATE NOCASE AND id <> ?', [$name, $exceptId])->fetchColumn();
}

function ml_admin_count(): int
{
    return (int) ml_q("SELECT COUNT(*) FROM admins WHERE role = 'admin'")->fetchColumn();
}

function ml_admin_user_add(): void
{
    $name = p('username');
    $pw = (string) ($_POST['password'] ?? '');
    $role = p('role');
    if ($name === '' || $pw === '') {
        ml_flash('Please enter a username and a password.', 'err');
        ml_redirect(admin_url('users'));
    }
    if (!isset(ml_roles()[$role])) {
        $role = 'editor';
    }
    if (ml_username_taken($name)) {
        ml_flash('That username is already used by someone else.', 'err');
        ml_redirect(admin_url('users'));
    }
    ml_q('INSERT INTO admins (username, pass, role, created_at) VALUES (?, ?, ?, ?)', [$name, password_hash($pw, PASSWORD_DEFAULT), $role, now()]);
    ml_flash(at(':name can now log in as :role. Send them the username and password yourself.', [':name' => $name, ':role' => at(ml_roles()[$role])]));
    ml_redirect(admin_url('users'));
}

function ml_admin_user_action(int $id, string $action): void
{
    $me = ml_admin_user();
    $row = ml_q('SELECT id, username, role FROM admins WHERE id = ?', [$id])->fetch();
    if (!$row) {
        ml_flash('That person no longer exists.', 'err');
        ml_redirect(admin_url('users'));
    }
    $isMe = (int) $row['id'] === (int) $me['id'];
    switch ($action) {
        case 'role':
            $role = p('role');
            if (!isset(ml_roles()[$role]) || $role === $row['role']) {
                break;
            }
            if ($isMe) {
                ml_flash('You cannot change your own role. Ask another admin.', 'err');
                break;
            }
            if ($row['role'] === 'admin' && ml_admin_count() <= 1) {
                ml_flash('There must always be at least one admin.', 'err');
                break;
            }
            ml_q('UPDATE admins SET role = ? WHERE id = ?', [$role, $id]);
            ml_flash(at(':name is now :role.', [':name' => $row['username'], ':role' => at(ml_roles()[$role])]));
            break;
        case 'password':
            $pw = (string) ($_POST['password'] ?? '');
            if ($pw === '') {
                ml_flash('Please enter the new password.', 'err');
                break;
            }
            ml_q('UPDATE admins SET pass = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            ml_flash(at('New password set for :name. Send it to them yourself.', [':name' => $row['username']]));
            break;
        case 'remove':
            if ($isMe) {
                ml_flash('You cannot remove yourself.', 'err');
                break;
            }
            if ($row['role'] === 'admin' && ml_admin_count() <= 1) {
                ml_flash('There must always be at least one admin.', 'err');
                break;
            }
            ml_q('DELETE FROM admins WHERE id = ?', [$id]);
            ml_flash(at(':name was removed and can no longer log in.', [':name' => $row['username']]));
            break;
    }
    ml_redirect(admin_url('users'));
}
