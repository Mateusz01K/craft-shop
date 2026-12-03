<?php

declare(strict_types=1);

use CraftShop\App\Router;
use CraftShop\Controller\Admin;
use CraftShop\Controller\CartController;
use CraftShop\Controller\CheckoutController;
use CraftShop\Controller\ShopController;

// Every URL of the app in one place: from the path to the controller method.

$router = new Router();

// Shop
$router->get('/', [ShopController::class, 'index']);
$router->get('/category/{slug}', [ShopController::class, 'category']);
$router->get('/product/{slug}', [ShopController::class, 'product']);
$router->get('/img/product/{id}.svg', [ShopController::class, 'image']);
$router->get('/feed/price-comparison.xml', [ShopController::class, 'feed']);

// Cart
$router->get('/cart', [CartController::class, 'show']);
$router->get('/cart/drawer', [CartController::class, 'drawer']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

// Checkout
$router->get('/checkout', [CheckoutController::class, 'form']);
$router->post('/checkout', [CheckoutController::class, 'submit']);
$router->get('/order/{number}', [CheckoutController::class, 'thanks']);

// Seller panel
$router->get('/admin/login', [Admin\AuthController::class, 'form']);
$router->post('/admin/login', [Admin\AuthController::class, 'login']);
$router->post('/admin/logout', [Admin\AuthController::class, 'logout']);
$router->get('/admin', [Admin\DashboardController::class, 'index']);

$router->get('/admin/products', [Admin\ProductController::class, 'index']);
$router->get('/admin/products/new', [Admin\ProductController::class, 'create']);
$router->post('/admin/products/new', [Admin\ProductController::class, 'store']);
$router->get('/admin/products/{id}', [Admin\ProductController::class, 'edit']);
$router->post('/admin/products/{id}', [Admin\ProductController::class, 'update']);
$router->post('/admin/products/{id}/field', [Admin\ProductController::class, 'quickUpdate']);

$router->get('/admin/orders', [Admin\OrderController::class, 'index']);
$router->get('/admin/orders/{id}', [Admin\OrderController::class, 'show']);
$router->post('/admin/orders/{id}/status', [Admin\OrderController::class, 'status']);

$router->get('/admin/theme', [Admin\ThemeController::class, 'edit']);
$router->post('/admin/theme', [Admin\ThemeController::class, 'save']);
$router->post('/admin/theme/preview', [Admin\ThemeController::class, 'preview']);

return $router;
