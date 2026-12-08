<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/hello', [HomeController::class, 'hello']);
    $router->get('/rajo', [HomeController::class, 'rajo']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/login', [AuthController::class, 'showLogin']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->get('/register', [AuthController::class, 'showRegister']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/logout', [AuthController::class, 'logout']);

        $router->group('/dashboard', function (Router $router) {
            $router->get('', [AuthController::class, 'dashboard']);
        }, [AuthMiddleware::class]);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
        
    }

    $router->get('/clients', [\App\Controller\ClientController::class, 'index'])
       ->addMiddleware(\App\Middleware\AuthMiddleware::class);
    $router->get('/clients/@id:[0-9]+', [\App\Controller\ClientController::class, 'show'])->addMiddleware(AuthMiddleware::class);

    $router->get('/clients/create', [\App\Controller\ClientController::class, 'create'])->addMiddleware(AuthMiddleware::class);
    $router->post('/clients/store', [\App\Controller\ClientController::class, 'store'])->addMiddleware(AuthMiddleware::class);

    $router->get('/clients/@id:[0-9]+/edit', [\App\Controller\ClientController::class, 'edit'])->addMiddleware(AuthMiddleware::class);
    $router->post('/clients/@id:[0-9]+/update', [\App\Controller\ClientController::class, 'update'])->addMiddleware(AuthMiddleware::class);

    $router->post('/clients/@id:[0-9]+/delete', [\App\Controller\ClientController::class, 'delete'])->addMiddleware(AuthMiddleware::class);

}, [SecurityHeadersMiddleware::class]);
