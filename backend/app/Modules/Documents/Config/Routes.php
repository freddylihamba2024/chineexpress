<?php

use App\Modules\Documents\Controllers\DocumentController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];

$routes->get('me/quotes/(:num)/pdf', [DocumentController::class, 'myQuote'], $customer);
$routes->get('me/orders/(:num)/pdf', [DocumentController::class, 'myInvoice'], $customer);
$routes->get('me/payments/(:num)/pdf', [DocumentController::class, 'myReceipt'], $customer);

// Mêmes droits que la fiche.
$routes->get('admin/quotes/(:num)/pdf', [DocumentController::class, 'quote'], ['filter' => 'auth:quotes.view']);
$routes->get('admin/orders/(:num)/pdf', [DocumentController::class, 'invoice'], ['filter' => 'auth:orders.view']);
$routes->get('admin/payments/(:num)/pdf', [DocumentController::class, 'receipt'], ['filter' => 'auth:payments.view']);
