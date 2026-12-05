<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// If the host's document root is the repository root (the repo-root .htaccess
// rewrites requests into public/), $_SERVER['SCRIPT_NAME'] would contain
// "/public/index.php" and Laravel would generate wrong URLs. Normalize it so
// generated URLs stay at the site root. Harmless when docroot is public/.
if (isset($_SERVER['REQUEST_URI'], $_SERVER['SCRIPT_NAME'])
    && str_contains($_SERVER['SCRIPT_NAME'], '/public/index.php')) {
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '';
    if (! str_starts_with($requestPath, '/public/')) {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
