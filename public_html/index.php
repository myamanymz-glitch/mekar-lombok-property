<?php
/*
 * Mekar Lombok Property - front door.
 * Everything else lives in the "private" folder, which sits NEXT TO this folder
 * (outside public_html) so nobody can download it:
 *
 *   .../public_html/   <- contents of /public
 *   .../private/       <- contents of /private
 */

// Local preview (php -S): let the built-in server serve real files (CSS, JS, images).
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($file) && !preg_match('/\.php$/i', $file)) {
        return false;
    }
}

$mlPrivate = dirname(__DIR__) . '/private';
if (!is_dir($mlPrivate)) {
    // Fallback if your host only allows files inside public_html.
    $mlPrivate = __DIR__ . '/private';
}
if (!is_file($mlPrivate . '/app/bootstrap.php')) {
    http_response_code(500);
    exit('Setup problem: the "private" folder was not found next to public_html.');
}

define('ML_PUBLIC', __DIR__);
require $mlPrivate . '/app/bootstrap.php';
ml_dispatch();
