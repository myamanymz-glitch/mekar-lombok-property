<?php
declare(strict_types=1);

/* ---------- Output & URLs ---------- */

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ml_cfg(string $k, $default = null)
{
    return $GLOBALS['ml_config'][$k] ?? $default;
}

function ml_base(): string
{
    static $b = null;
    if ($b === null) {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $b = rtrim($d, '/');
    }
    return $b;
}

function ml_request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri = rawurldecode($uri);
    $base = ml_base();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return trim($uri, '/');
}

/** Public URL in the current (or given) language. */
function url(string $path = '', array $q = [], ?string $lang = null): string
{
    $lang = $lang ?? ml_lang();
    $path = trim($path, '/');
    $u = ml_base() . ($lang === 'id' ? '/id' : '') . '/' . $path;
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== []);
    return $u . ($q ? '?' . http_build_query($q) : '');
}

function admin_url(string $path = '', array $q = []): string
{
    $u = ml_base() . '/admin' . ($path !== '' ? '/' . trim($path, '/') : '');
    return $u . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $p): string
{
    $f = ML_PUBLIC . '/assets/' . $p;
    $v = is_file($f) ? (string) filemtime($f) : ML_VERSION;
    return ml_base() . '/assets/' . $p . '?v=' . $v;
}

function upload_url(?string $file): string
{
    return $file ? ml_base() . '/uploads/' . $file : '';
}

function thumb_url(?string $file): string
{
    if (!$file) {
        return '';
    }
    $t = ml_thumb_name($file);
    return is_file(ML_PUBLIC . '/uploads/' . $t) ? upload_url($t) : upload_url($file);
}

function ml_origin(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host);
    return ($https ? 'https' : 'http') . '://' . $host;
}

function abs_url(string $u): string
{
    return preg_match('~^https?://~', $u) ? $u : ml_origin() . $u;
}

function ml_redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

/* ---------- Views ---------- */

function ml_view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include ML_PRIVATE . '/views/' . $name . '.php';
    return (string) ob_get_clean();
}

/* ---------- Settings ---------- */

function setting(string $k, string $default = ''): string
{
    $all = ml_settings();
    return array_key_exists($k, $all) && $all[$k] !== null ? (string) $all[$k] : $default;
}

/** Localized setting: key_en / key_id with English fallback. */
function setting_l(string $k): string
{
    $v = ml_lang() === 'id' ? setting($k . '_id') : '';
    return $v !== '' ? $v : setting($k . '_en');
}

/** Localized listing/area field with English fallback. */
function L(array $row, string $field): string
{
    if (ml_lang() === 'id' && trim((string) ($row[$field . '_id'] ?? '')) !== '') {
        return (string) $row[$field . '_id'];
    }
    return (string) ($row[$field . '_en'] ?? '');
}

/* ---------- Text helpers ---------- */

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($t !== false) {
            $s = $t;
        }
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string) $s, '-');
    return $s !== '' ? substr($s, 0, 80) : 'item';
}

function paragraphs(string $text): string
{
    $text = trim(str_replace("\r", '', $text));
    if ($text === '') {
        return '';
    }
    $out = '';
    foreach (preg_split("/\n{2,}/", $text) as $p) {
        $out .= '<p>' . nl2br(e(trim($p))) . "</p>\n";
    }
    return $out;
}

function excerpt(string $s, int $len = 150): string
{
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)));
    if (mb_strlen($s) <= $len) {
        return $s;
    }
    $cut = mb_substr($s, 0, $len);
    $sp = mb_strrpos($cut, ' ');
    return rtrim(mb_substr($cut, 0, $sp ?: $len), ',.;: ') . '…';
}

function num_trim(float $v, int $dec = 2): string
{
    $s = number_format($v, $dec, '.', '');
    if (str_contains($s, '.')) {
        $s = rtrim(rtrim($s, '0'), '.');
    }
    if (ml_lang() === 'id') {
        $s = str_replace('.', ',', $s);
    }
    return $s;
}

function num_fmt(float $v): string
{
    return ml_lang() === 'id' ? number_format($v, 0, ',', '.') : number_format($v, 0, '.', ',');
}

/** "1 listing" / "5 listings" (translated) */
/**
 * Picture for an area card: the photo chosen in Admin -> Areas, else the standard picture
 * shipped in assets/img/areas/<slug>.jpg, else a photo from one of its listings.
 */
function area_img(array $a): string
{
    if (!empty($a['image'])) {
        return thumb_url($a['image']);
    }
    if (is_file(ML_PUBLIC . '/assets/img/areas/' . $a['slug'] . '.jpg')) {
        return asset('img/areas/' . $a['slug'] . '.jpg');
    }
    return !empty($a['cover']) ? thumb_url($a['cover']) : '';
}

/** "3 listings", or "Listings coming soon" while an area is still empty. */
function area_count(int $n): string
{
    return $n > 0 ? n_listings($n) : t('Listings coming soon');
}

function n_listings(int $n): string
{
    return $n . ' ' . t($n === 1 ? 'listing' : 'listings');
}

/* ---------- Money & sizes ---------- */

function fmt_idr(int $n): string
{
    $id = ml_lang() === 'id';
    $cur = $id ? 'Rp ' : 'IDR ';
    if ($n >= 1000000000) {
        return $cur . num_trim($n / 1e9) . ' ' . ($id ? 'miliar' : 'Billion');
    }
    if ($n >= 1000000) {
        return $cur . num_trim($n / 1e6, 1) . ' ' . ($id ? 'juta' : 'Million');
    }
    return $cur . num_fmt($n);
}

function fmt_idr_full(int $n): string
{
    return (ml_lang() === 'id' ? 'Rp ' : 'IDR ') . num_fmt($n);
}

/** Manual rate typed in the admin (used when automatic is off or no live rate is available). */
function usd_rate_manual(): float
{
    $r = (float) str_replace([',', ' '], '', setting('usd_rate', '16500'));
    return $r > 0 ? $r : 16500.0;
}

function usd_rate_auto(): bool
{
    return setting('usd_auto', '1') === '1';
}

/** 1 USD in IDR: the live market rate (refreshed every 12 hours) or the manual one. */
function usd_rate(): float
{
    if (!usd_rate_auto()) {
        return usd_rate_manual();
    }
    usd_rate_refresh();
    $live = (float) setting('usd_rate_live', '0');
    return $live > 0 ? $live : usd_rate_manual();
}

/** Fetch the live rate when the stored one is older than 12 hours. Never slows a page by more than a few seconds, and only twice a day. */
function usd_rate_refresh(bool $force = false): bool
{
    static $done = false;
    if ($done && !$force) {
        return false;
    }
    $done = true;
    $checked = (int) setting('usd_rate_checked', '0');
    if (!$force && time() - $checked < 12 * 3600) {
        return false;
    }
    $sources = [
        'https://open.er-api.com/v6/latest/USD' => fn($d) => $d['rates']['IDR'] ?? null,
        'https://api.frankfurter.dev/v1/latest?base=USD&symbols=IDR' => fn($d) => $d['rates']['IDR'] ?? null,
    ];
    foreach ($sources as $url => $pick) {
        $json = usd_http_get($url);
        $d = $json ? json_decode($json, true) : null;
        $rate = is_array($d) ? (float) ($pick($d) ?? 0) : 0;
        if ($rate > 5000 && $rate < 100000) { // sanity check
            ml_set_setting('usd_rate_live', (string) round($rate));
            ml_set_setting('usd_rate_updated', date('Y-m-d H:i:s'));
            ml_set_setting('usd_rate_checked', (string) time());
            ml_settings(true);
            return true;
        }
    }
    // Both sources failed: try again in about an hour, keep the last known rate.
    ml_set_setting('usd_rate_checked', (string) (time() - 11 * 3600));
    ml_settings(true);
    return false;
}

function usd_http_get(string $url): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'Mozilla/5.0 (rate check)']);
        $out = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return is_string($out) && $code === 200 ? $out : null;
    }
    if (ini_get('allow_url_fopen')) {
        $out = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 4]]));
        return is_string($out) ? $out : null;
    }
    return null;
}

function fmt_usd(int $idr): string
{
    $usd = $idr / usd_rate();
    $usd = $usd >= 10000 ? round($usd / 100) * 100 : round($usd);
    return '$' . number_format($usd, 0, '.', ',');
}

function unit_suffix(string $unit): string
{
    return match ($unit) {
        'per_are' => ' <small>/ are</small>',
        'per_year' => ' <small>/ ' . e(t('year')) . '</small>',
        default => '',
    };
}

/** Price as dual-currency HTML (CSS shows IDR or USD). */
function price_html(array $l, bool $unit = true): string
{
    $p = (int) ($l['price'] ?? 0);
    if ($p <= 0) {
        return '<span class="price-por">' . e(t('Price on request')) . '</span>';
    }
    $u = $unit ? unit_suffix((string) $l['price_unit']) : '';
    return '<span class="p-idr">' . e(fmt_idr($p)) . $u . '</span><span class="p-usd">' . e(fmt_usd($p)) . $u . '</span>';
}

function money_html(int $idr): string
{
    return '<span class="p-idr">' . e(fmt_idr($idr)) . '</span><span class="p-usd">' . e(fmt_usd($idr)) . '</span>';
}

function fmt_land(?float $m2): string
{
    $m2 = (float) $m2;
    if ($m2 <= 0) {
        return '';
    }
    if ($m2 >= 10000) {
        return num_trim($m2 / 10000) . ' ha';
    }
    return num_trim($m2 / 100) . ' are';
}

function fmt_m2(?float $m2): string
{
    $m2 = (float) $m2;
    return $m2 > 0 ? num_fmt($m2) . ' m²' : '';
}

/* ---------- WhatsApp ---------- */

function wa_number(): string
{
    return preg_replace('/\D+/', '', setting('whatsapp'));
}

/** WhatsApp number for people to read: 6281902122026 -> +62 819-0212-2026. */
function wa_display(): string
{
    $n = wa_number();
    if (str_starts_with($n, '62') && strlen($n) >= 10) {
        $rest = substr($n, 2);
        return '+62 ' . implode('-', array_filter([substr($rest, 0, 3), substr($rest, 3, 4), substr($rest, 7)], 'strlen'));
    }
    return $n !== '' ? '+' . $n : '';
}

function wa_link(string $text = ''): string
{
    $n = wa_number();
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/* ---------- Security ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_bot(): bool
{
    $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|headless/', $ua);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function g(string $k, string $default = ''): string
{
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function p(string $k, string $default = ''): string
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
