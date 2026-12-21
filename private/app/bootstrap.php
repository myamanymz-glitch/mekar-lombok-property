<?php
declare(strict_types=1);

define('ML_PRIVATE', dirname(__DIR__));
define('ML_VERSION', '1.0.0');
// Database, sessions and logs. On the server this is private/storage.
// The local preview sets MLP_STORAGE to a folder outside the upload folder,
// so uploading the whole "private" folder can never overwrite the live database.
define('ML_STORAGE', rtrim((string) (getenv('MLP_STORAGE') ?: ML_PRIVATE . '/storage'), '/'));

$GLOBALS['ml_config'] = require ML_PRIVATE . '/config.php';

if (!is_dir(ML_STORAGE)) {
    @mkdir(ML_STORAGE, 0755, true);
}

date_default_timezone_set($GLOBALS['ml_config']['timezone'] ?? 'Asia/Makassar');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', ML_STORAGE . '/php-errors.log');
if (PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By'); // don't tell visitors the PHP version
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/db.php';
require __DIR__ . '/images.php';
require __DIR__ . '/listings.php';
require __DIR__ . '/seed.php';
require __DIR__ . '/public.php';
require __DIR__ . '/admin.php';

function ml_dispatch(): void
{
    $path = ml_request_path();

    // Language prefix: /id/... = Bahasa Indonesia, everything else English.
    $lang = 'en';
    if ($path === 'id' || str_starts_with($path, 'id/')) {
        $lang = 'id';
        $path = (string) substr($path, 3);
    }
    ml_set_lang($lang);
    $GLOBALS['ml_route_path'] = $path;

    try {
        ml_db();

        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            if ($lang === 'id') {
                ml_redirect(ml_base() . '/' . $path);
            }
            ml_admin_route(trim((string) substr($path, 5), '/'));
            return;
        }

        ml_public_route($path);
    } catch (Throwable $e) {
        error_log('[mlp] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Error</title><div style="font:16px system-ui;padding:40px;max-width:600px;margin:auto">'
            . '<h1>Something went wrong</h1><p>Please try again in a moment.</p>'
            . (PHP_SAPI === 'cli-server' ? '<pre style="white-space:pre-wrap;background:#f4f4f4;padding:12px">' . htmlspecialchars($e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()) . '</pre>' : '')
            . '</div>';
    }
}
