<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('CONFIG_FILE', ROOT . '/config/config.php');
define('LOCALES', ['uz', 'ru', 'en']);

date_default_timezone_set('Asia/Tashkent');
mb_internal_encoding('UTF-8');

require APP . '/helpers.php';
require APP . '/DB.php';
require APP . '/Router.php';
require APP . '/Auth.php';
require APP . '/Workflow.php';
require APP . '/schema.php';

foreach (glob(APP . '/controllers/*.php') as $file) {
    require $file;
}

$GLOBALS['config'] = is_file(CONFIG_FILE) ? require CONFIG_FILE : null;

$debug = (bool)($GLOBALS['config']['debug'] ?? false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-error.log');

if (PHP_SAPI !== 'cli') {
    session_name('ijsid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => is_https(),
    ]);
    session_start();
}

if ($GLOBALS['config']) {
    DB::connect($GLOBALS['config']['db']);
    schema_upgrade();
}
