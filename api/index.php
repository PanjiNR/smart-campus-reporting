<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/../public/index.php';
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Pastikan direktori tulis di Vercel berada di /tmp karena filesystem serverless bersifat read-only.
$tmpStorage = '/tmp/storage';
$dirs = [
    $tmpStorage.'/app/private',
    $tmpStorage.'/app/public',
    $tmpStorage.'/framework/cache/data',
    $tmpStorage.'/framework/sessions',
    $tmpStorage.'/framework/views',
    $tmpStorage.'/logs',
    '/tmp/bootstrap/cache',
];

foreach ($dirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Arahkan cache bootstrap dan view terkompilasi ke /tmp jika belum diset di Environment Variables.
$_ENV['APP_CONFIG_CACHE'] ??= '/tmp/bootstrap/cache/config.php';
$_ENV['APP_ROUTES_CACHE'] ??= '/tmp/bootstrap/cache/routes-v7.php';
$_ENV['APP_EVENTS_CACHE'] ??= '/tmp/bootstrap/cache/events.php';
$_ENV['APP_PACKAGES_CACHE'] ??= '/tmp/bootstrap/cache/packages.php';
$_ENV['APP_SERVICES_CACHE'] ??= '/tmp/bootstrap/cache/services.php';
$_ENV['VIEW_COMPILED_PATH'] ??= $tmpStorage.'/framework/views';

foreach ([
    'APP_CONFIG_CACHE',
    'APP_ROUTES_CACHE',
    'APP_EVENTS_CACHE',
    'APP_PACKAGES_CACHE',
    'APP_SERVICES_CACHE',
    'VIEW_COMPILED_PATH',
] as $key) {
    $_SERVER[$key] = $_ENV[$key];
    putenv($key.'='.$_ENV[$key]);
}

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($tmpStorage);

$app->handleRequest(Request::capture());
