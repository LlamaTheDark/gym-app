<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') { // NOTE: only runs when running PHP's built-in server.
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;

    if ($path !== '/' && is_file($file))
        return false; // NOTE: if we return false here, php will serve the file normally instead of using this router script
}

require_once __DIR__ . '/../src/Shared/Support/functions.php';

require_once __DIR__ . '/../bootstrap/session.php';
require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Shared\Http\Request;
use App\Shared\Http\Router;

use App\Home\HomeController;

$request = Request::capture();
$router = new Router();

$router->get('/', [HomeController::class, 'getHome']);

$router->dispatch($request);
