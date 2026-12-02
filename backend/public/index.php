<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// R17: PHP's built-in server (`php artisan serve`) treats a real public/ directory with an index file
// (public/docs/index.html) as the script for any deeper path, e.g. /docs/panels/admin gets
// SCRIPT_NAME=/docs/index.html and PATH_INFO=/panels/admin, so Laravel routed "/panels/admin" instead
// of the admin docs page. nginx/Apache already hand these requests to /index.php; mirror that here.
if (PHP_SAPI === 'cli-server' && ($_SERVER['SCRIPT_NAME'] ?? '/index.php') !== '/index.php') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php'.parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    unset($_SERVER['PATH_INFO']);
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
