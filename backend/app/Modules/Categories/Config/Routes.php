<?php

use App\Modules\Categories\Controllers\CategoryController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('catalog/categories', [CategoryController::class, 'catalog']);
$routes->get('admin/categories', [CategoryController::class, 'index'], ['filter' => 'auth:products.view']);
$routes->post('admin/categories', [CategoryController::class, 'create'], ['filter' => 'auth:products.create']);
$routes->put('admin/categories/(:num)', [CategoryController::class, 'update'], ['filter' => 'auth:products.update']);
$routes->post('admin/categories/(:num)/image', [CategoryController::class, 'image'], ['filter' => 'auth:products.update']);
$routes->delete('admin/categories/(:num)', [CategoryController::class, 'delete'], ['filter' => 'auth:products.validate']);
