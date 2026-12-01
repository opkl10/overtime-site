<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$config = require ROOT . '/config.php';

date_default_timezone_set($config['timezone'] ?? 'UTC');
if (!empty($config['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Base path (folder the site lives in, '' for domain root)
if ($config['base_path'] !== null) {
    $base = rtrim((string)$config['base_path'], '/');
} else {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = rtrim(dirname($script), '/'); // the site always runs through the root index.php
    if ($base === '.' || $base === '/') $base = '';
}
define('BASE', $base);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('IS_HTTPS', $https);

session_name('studio_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE === '' ? '/' : BASE . '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require ROOT . '/app/version.php';
require ROOT . '/app/store.php';
require ROOT . '/app/helpers.php';
require ROOT . '/app/i18n.php';
require ROOT . '/app/markdown.php';
require ROOT . '/app/richtext.php';
require ROOT . '/app/blocks.php';
require ROOT . '/app/fonts.php';
require ROOT . '/app/design.php';
require ROOT . '/app/translate.php';
require ROOT . '/app/updater.php';
require ROOT . '/app/cdkeys.php';
require ROOT . '/app/gamebuilds.php';

store_ready(); // creates /data with sample content on first visit
ensure_home_page();
register_shutdown_function('maybe_auto_update'); // daily update check, after the page is sent
register_shutdown_function('translate_run_queue'); // automatic English translation, after the page is sent
