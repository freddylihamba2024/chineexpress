<?php

use App\Modules\Payments\Controllers\MyPaymentController;
use App\Modules\Payments\Controllers\PaymentController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];
$view     = ['filter' => 'auth:payments.view'];
$create   = ['filter' => 'auth:payments.create'];
$validate = ['filter' => 'auth:payments.validate'];

$routes->get('me/payment-instructions', [MyPaymentController::class, 'instructions'], $customer);
$routes->get('me/payments', [MyPaymentController::class, 'index'], $customer);
$routes->get('me/payments/(:num)', [MyPaymentController::class, 'show'], $customer);
$routes->post('me/orders/(:num)/payments', [MyPaymentController::class, 'create'], $customer);
$routes->post('me/payments/(:num)/proof', [MyPaymentController::class, 'attachProof'], $customer);
$routes->post('me/payments/(:num)/cancel', [MyPaymentController::class, 'cancel'], $customer);

$routes->get('admin/payments', [PaymentController::class, 'index'], $view);
$routes->get('admin/payments/(:num)', [PaymentController::class, 'show'], $view);
$routes->post('admin/orders/(:num)/payments', [PaymentController::class, 'create'], $create);
$routes->post('admin/payments/(:num)/files', [PaymentController::class, 'attach'], $create);
$routes->post('admin/payments/(:num)/confirm', [PaymentController::class, 'confirm'], $validate);
$routes->post('admin/payments/(:num)/reject', [PaymentController::class, 'reject'], $validate);
$routes->get('admin/refunds', [PaymentController::class, 'refunds'], $view);
$routes->post('admin/payments/(:num)/refunds', [PaymentController::class, 'requestRefund'], $create);
$routes->put('admin/refunds/(:num)/status', [PaymentController::class, 'changeRefundStatus'], $validate);
