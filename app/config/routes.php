<?php

declare(strict_types=1);

use App\Exceptions\UnauthorizedException;
use Phalcon\Auth\Adapter\Memory;
use Phalcon\Auth\Guard\Token;
use Phalcon\Mvc\Router\Group;

/** @var \Phalcon\Mvc\Router $router */
/** @var \Phalcon\Di\DiInterface $container */

$router->addGet('/', 'web::role');
$router->addGet('/client', 'web::client');
$router->addGet('/client/{path:.*}', 'web::client');
$router->addGet('/manager', 'web::manager');
$router->addGet('/manager/{path:.*}', 'web::manager');

$api = new Group([
    'namespace' => 'App\Controllers\Api',
]);
$api->setPrefix('/api/v1');
$guard = Token::fromOptions(
    Memory::fromOptions(
        $container->getShared('security'),
        [
            'users' => [
                [
                    'id' => 1,
                    'api_token' => getenv('API_TOKEN') ?: 'dev-secret-token',
                ],
            ],
        ]
    ),
    $container,
    [
        'inputKey' => 'api_token',
        'storageKey' => 'api_token',
    ]
);
$api->beforeMatch(function () use ($guard, $container) {
    if (!$guard->check()) {
        throw new UnauthorizedException();
    }
    $container->getShared('view')->disable();
    return true;
});

$api->addGet('/presets', 'Presets::index');
$api->addPost('/presets', 'Presets::create');
$api->addGet('/presets/{id:[0-9]+}', 'Presets::get');
$api->addPut('/presets/{id:[0-9]+}', 'Presets::update');
$api->addDelete('/presets/{id:[0-9]+}', 'Presets::delete');
$api->addPost('/presets/{id:[0-9]+}/book', 'Presets::book');

$api->addGet('/products', 'Products::index');
$api->addPost('/products', 'Products::create');
$api->addGet('/products/{id:[0-9]+}', 'Products::get');
$api->addPut('/products/{id:[0-9]+}', 'Products::update');
$api->addDelete('/products/{id:[0-9]+}', 'Products::delete');

$router->mount($api);
