<?php

use App\Modules\ProductImports\Controllers\ImportController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('admin/imports', [ImportController::class, 'index'], ['filter' => 'auth:products.view']);
$routes->get('admin/imports/(:num)', [ImportController::class, 'show'], ['filter' => 'auth:products.view']);
$routes->post('admin/imports', [ImportController::class, 'create'], ['filter' => 'auth:products.create']);
$routes->post('admin/imports/capture', [ImportController::class, 'capture'], ['filter' => 'auth:products.create']);
$routes->post('admin/imports/prices', [ImportController::class, 'prices'], ['filter' => 'auth:products.create']);
$routes->post('admin/imports/(:num)/confirm', [ImportController::class, 'confirm'], ['filter' => 'auth:products.create']);
$routes->post('admin/imports/(:num)/reject', [ImportController::class, 'reject'], ['filter' => 'auth:products.create']);
