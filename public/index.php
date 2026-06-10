<?php

declare(strict_types=1);

use App\Http\Request;
use App\Http\Router;

/**
 * Single entry point (front controller). The web server rewrites every request
 * that is not a real file to this script.
 */

/** @var array{0: \Psr\Container\ContainerInterface, 1: Router} $app */
$app = require __DIR__ . '/../bootstrap.php';
[, $router] = $app;

$request = Request::fromGlobals();
$response = $router->dispatch($request);
$response->send();
