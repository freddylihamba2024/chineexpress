<?php

use App\Modules\Orders\Controllers\MyOrderController;
use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Orders\Controllers\ProfitController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];
$update   = ['filter' => 'auth:orders.update'];
$profits  = ['filter' => 'auth:profits.view'];

$routes->get('me/orders', [MyOrderController::class, 'index'], $customer);
$routes->get('me/orders/(:num)', [MyOrderController::class, 'show'], $customer);
$routes->post('me/orders/(:num)/cancel', [MyOrderController::class, 'cancel'], $customer);

$routes->get('admin/orders', [OrderController::class, 'index'], ['filter' => 'auth:orders.view']);
$routes->get('admin/orders/(:num)', [OrderController::class, 'show'], ['filter' => 'auth:orders.view']);
$routes->put('admin/orders/(:num)', [OrderController::class, 'update'], $update);
$routes->put('admin/orders/(:num)/shipping', [OrderController::class, 'setShipping'], $update);
$routes->put('admin/orders/(:num)/status', [OrderController::class, 'changeStatus'], $update);
$routes->post('admin/orders/(:num)/resume', [OrderController::class, 'resume'], $update);
$routes->post('admin/orders/(:num)/cancel', [OrderController::class, 'cancel'], ['filter' => 'auth:orders.validate']);

$routes->get('admin/reports/profits', [ProfitController::class, 'report'], $profits);
$routes->get('admin/orders/(:num)/profit', [ProfitController::class, 'show'], $profits);
$routes->post('admin/orders/(:num)/costs', [ProfitController::class, 'addCost'], $profits);
$routes->delete('admin/orders/(:num)/costs/(:num)', [ProfitController::class, 'removeCost'], $profits);
