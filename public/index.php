<?php

declare(strict_types=1);

$root = (string) dirname(__DIR__);
require $root . '/vendor/autoload.php';

use App\Exceptions\ApiException;
use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Di\FactoryDefault;
use Phalcon\Mvc\Application;
use Phalcon\Autoload\Loader;
use Phalcon\Mvc\Router;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Volt;
use App\Services\PresetService;
use App\Services\ProductService;


$loader = new Loader();
$loader->setNamespaces([
  'App' => $root . '/app/',
]);
$loader->register();

$container = new FactoryDefault();

$container->setShared('db', function () {
    return new Mysql([
    'host' => getenv('DB_HOST') ?: 'db',
    'dbname' => getenv('DB_NAME') ?: 'db',
    'username' => getenv('DB_USER') ?: 'db',
    'password' => getenv('DB_PASS') ?: 'db',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    ]);
});

$container->setShared('view', function () use ($container, $root) {
    $view = new View();
    $view->setViewsDir($root . '/app/views/');
    $view->setLayoutsDir('layouts/');
    $view->setLayout('main');

    $view->registerEngines([
    '.volt' => function (View $view) use ($container, $root) {
        $volt = new Volt($view, $container);
        $cacheDir = $root . '/storage/cache/volt/';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
        $volt->setOptions([
        'always' => true,
        'path' => $cacheDir,
        ]);

        return $volt;
    },
    ]);

    return $view;
});

$container->setShared('router', function () use ($root, $container) {
    $router = new Router(false);
    $router->setDefaultNamespace('App\\Controllers');
    require $root . '/app/config/routes.php';
    return $router;
});

$container->setShared('presetService', function () use ($container) {
    return new PresetService($container->getShared('db'));
});

$container->setShared('productService', function () use ($container) {
    return new ProductService(
        $container->getShared('db'),
        $container->getShared('presetService')
    );
});

$application = new Application($container);

try {
    $response = $application->handle($_SERVER['REQUEST_URI']);
    $response->send();
} catch (ApiException $e) {
    http_response_code($e->statusCode);
    header('Content-Type: application/json');
    echo json_encode([
    'error' => [
      'code' => $e->errorCode,
      'message' => $e->getMessage(),
      'details' => $e->details,
    ],
    ], JSON_UNESCAPED_UNICODE);
} catch (\Phalcon\Mvc\Dispatcher\Exception $e) {
    http_response_code(404);
    echo json_encode([
    'error' => [
      'code' => 'NOT_FOUND',
      'message' => $e->getMessage(),
      'details' => [],
    ],
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
    'error' => [
      'code' => 'INTERNAL_ERROR',
      'message' => 'Internal server error: ' . $e->getMessage(),
      'details' => [],
    ],
    ], JSON_UNESCAPED_UNICODE);
}
