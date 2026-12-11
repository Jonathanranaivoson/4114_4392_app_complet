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
use App\Controller\DashboardController;
use App\Controller\AdminUserController;
use App\Controller\AdminTrashController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ClientAccessMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use App\Controller\OrderController;
use flight\net\Router;
use App\Controller\ProductController;
use App\Controller\ProfileController;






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

        $router->group('/admin/users', function (Router $router) {
            $router->get('', [AdminUserController::class, 'index']);
            $router->post('/@id:[0-9]+/role', [AdminUserController::class, 'updateRole']);
        }, [AdminMiddleware::class]);

        $router->get('/dashboard', [DashboardController::class, 'index'])
            ->addMiddleware(AuthMiddleware::class);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
        
    }

    $router->get('/clients', [\App\Controller\ClientController::class, 'index'])
       ->addMiddleware(AuthMiddleware::class)
       ->addMiddleware(ClientAccessMiddleware::class);
    $router->get('/clients/@id:[0-9]+', [\App\Controller\ClientController::class, 'show'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class);

    $router->get('/clients/create', [\App\Controller\ClientController::class, 'create'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class);
    $router->post('/clients/store', [\App\Controller\ClientController::class, 'store'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class);

    $router->get('/clients/@id:[0-9]+/edit', [\App\Controller\ClientController::class, 'edit'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);
    $router->post('/clients/@id:[0-9]+/update', [\App\Controller\ClientController::class, 'update'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

    $router->post('/clients/@id:[0-9]+/delete', [\App\Controller\ClientController::class, 'delete'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

    $router->post('/clients/@id:[0-9]+/restore', [\App\Controller\ClientController::class, 'restore'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ClientAccessMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

    $router->get('/profile', [ProfileController::class, 'edit'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/profile', [ProfileController::class, 'update'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/profile/password', [ProfileController::class, 'changePassword'])
        ->addMiddleware(AuthMiddleware::class);

    $router->get('/produits', [ProductController::class, 'index'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/produits/creer', [ProductController::class, 'create'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/produits/creer', [ProductController::class, 'store'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/produits/@id/modifier', [ProductController::class, 'edit'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/produits/@id/modifier', [ProductController::class, 'update'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/produits/@id:[0-9]+', [ProductController::class, 'show'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/commandes/creer', [OrderController::class, 'create'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/commandes/creer', [OrderController::class, 'store'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/commandes', [OrderController::class, 'index'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/commandes/@id:[0-9]+/modifier', [OrderController::class, 'edit'])
        ->addMiddleware(AuthMiddleware::class);
    $router->post('/commandes/@id:[0-9]+/modifier', [OrderController::class, 'update'])
        ->addMiddleware(AuthMiddleware::class);
    $router->get('/commandes/@id:[0-9]+', [OrderController::class, 'show'])
        ->addMiddleware(AuthMiddleware::class);

            $router->post('/commandes/@id:[0-9]+/valider', [OrderController::class, 'validate'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

    $router->post('/commandes/@id:[0-9]+/livrer', [OrderController::class, 'deliver'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

    $router->post('/commandes/@id:[0-9]+/annuler', [OrderController::class, 'cancel'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);


    $router->group('/admin', function (Router $router) {
        $router->get('/dashboard', [AdminUserController::class, 'dashboard']);
    }, [AuthMiddleware::class, AdminMiddleware::class]);     
    
    $router->group('/admin/trash', function (Router $router) {
        $router->get('', [AdminTrashController::class, 'index']);
        $router->post('/@type:[a-z]+/@id:[0-9]+/restore', [AdminTrashController::class, 'restore']);
        $router->post('/@type:[a-z]+/@id:[0-9]+/delete', [AdminTrashController::class, 'hardDelete']);
    }, [AuthMiddleware::class, AdminMiddleware::class]);

    $router->post('/produits/@id:[0-9]+/supprimer', [ProductController::class, 'delete'])
        ->addMiddleware(AuthMiddleware::class)
        ->addMiddleware(ManagerMiddleware::class);

}, [SecurityHeadersMiddleware::class]);
