<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\WebsiteController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\WebsitePreviewMiddleware;

require __DIR__ . '/../app/Core/Router.php';

$publicEntry = ($argv[1] ?? '') === 'public';
if ($publicEntry) {
    define('FOCUS_PUBLIC_ENTRY', true);
}
$_SERVER['HTTP_HOST'] = 'focusgroup.cd';
putenv('FOCUS_WEBSITE_PREVIEW=1');
putenv('FOCUS_WEBSITE_HOME=1');
$router = new Router();
require __DIR__ . '/../routes/web.php';
$routes = (new ReflectionProperty(Router::class, 'routes'))->getValue($router);
$root = $routes['GET']['/'];
$expectedAction = $publicEntry ? [WebsiteController::class, 'home'] : [DashboardController::class, 'index'];
$expectedMiddleware = $publicEntry ? [WebsitePreviewMiddleware::class] : [AuthMiddleware::class];
if ($root['action'] !== $expectedAction || $root['middleware'] !== $expectedMiddleware) {
    throw new RuntimeException('Unexpected root route');
}
if (!isset($routes['POST']['/site/projet']) || $routes['GET']['/site']['middleware'] !== [WebsitePreviewMiddleware::class]) {
    throw new RuntimeException('Public routes are missing or not gated');
}
if (isset($routes['GET']['/website-admin/projects']) === $publicEntry || isset($routes['GET']['/login']) === $publicEntry) {
    throw new RuntimeException('ERP routes must only be available through the ERP entry');
}
echo $publicEntry ? "Public routing passed.\n" : "ERP routing passed.\n";
