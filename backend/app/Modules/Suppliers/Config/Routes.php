<?php

use App\Modules\Suppliers\Controllers\SupplierController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('admin/suppliers', [SupplierController::class, 'index'], ['filter' => 'auth:suppliers.view']);
$routes->get('admin/suppliers/(:num)', [SupplierController::class, 'show'], ['filter' => 'auth:suppliers.view']);
$routes->post('admin/suppliers', [SupplierController::class, 'create'], ['filter' => 'auth:suppliers.create']);
$routes->put('admin/suppliers/(:num)', [SupplierController::class, 'update'], ['filter' => 'auth:suppliers.update']);
$routes->put('admin/suppliers/(:num)/status', [SupplierController::class, 'changeStatus'], ['filter' => 'auth:suppliers.validate']);
$routes->put('admin/suppliers/(:num)/verification', [SupplierController::class, 'verify'], ['filter' => 'auth:suppliers.validate']);
$routes->put('admin/suppliers/(:num)/products/(:num)', [SupplierController::class, 'linkProduct'], ['filter' => 'auth:suppliers.update']);
$routes->get('partner/suppliers', [SupplierController::class, 'options'], ['filter' => 'auth:supplier_quotes.create']);
$routes->post('partner/suppliers', [SupplierController::class, 'propose'], ['filter' => 'auth:supplier_quotes.create']);
