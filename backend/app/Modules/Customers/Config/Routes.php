<?php

use App\Modules\Customers\Controllers\AddressController;
use App\Modules\Customers\Controllers\CustomerController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];

$routes->get('me/addresses', [AddressController::class, 'index'], $customer);
$routes->post('me/addresses', [AddressController::class, 'create'], $customer);
$routes->put('me/addresses/(:num)', [AddressController::class, 'update'], $customer);
$routes->delete('me/addresses/(:num)', [AddressController::class, 'delete'], $customer);
$routes->get('me/company', [AddressController::class, 'company'], $customer);
$routes->put('me/company', [AddressController::class, 'updateCompany'], $customer);

$routes->get('admin/customers', [CustomerController::class, 'index'], ['filter' => 'auth:customers.view']);
$routes->get('admin/customers/(:num)', [CustomerController::class, 'show'], ['filter' => 'auth:customers.view']);
$routes->put('admin/customers/(:num)/status', [CustomerController::class, 'changeStatus'], ['filter' => 'auth:customers.update']);
