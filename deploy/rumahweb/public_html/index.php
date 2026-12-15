<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// /home/CPANEL_USER/public_html/index.php
// /home/CPANEL_USER/kekoding/backend (private Laravel source)
// Adjust this fixed path if the domain uses a different document root.
$backend = dirname(__DIR__).'/kekoding/backend';

if (!is_file($backend.'/vendor/autoload.php') || !is_file($backend.'/bootstrap/app.php')) {
    http_response_code(503);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['message' => 'Backend belum tersedia.']);
    exit;
}

if (file_exists($maintenance = $backend.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $backend.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $backend.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
