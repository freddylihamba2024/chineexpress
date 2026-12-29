<?php

use App\Modules\Procurement\Controllers\PartnerPurchaseController;
use App\Modules\Procurement\Controllers\PurchaseController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$view     = ['filter' => 'auth:purchases.view'];
$update   = ['filter' => 'auth:purchases.update'];
$validate = ['filter' => 'auth:purchases.validate'];

$routes->get('admin/purchases', [PurchaseController::class, 'index'], $view);
$routes->get('admin/purchases/(:num)', [PurchaseController::class, 'show'], $view);
$routes->post('admin/orders/(:num)/purchases', [PurchaseController::class, 'create'], ['filter' => 'auth:purchases.create']);
$routes->put('admin/purchases/(:num)', [PurchaseController::class, 'update'], $update);
$routes->put('admin/purchases/(:num)/assignment', [PurchaseController::class, 'assign'], $update);
// Approuver, ou annuler un achat approuvé, exige aussi purchases.validate (contrôlé par le service).
$routes->put('admin/purchases/(:num)/status', [PurchaseController::class, 'changeStatus'], $update);
$routes->put('admin/purchases/(:num)/step', [PurchaseController::class, 'changeStep'], $update);
$routes->post('admin/purchases/(:num)/files', [PurchaseController::class, 'attach'], $update);
$routes->post('admin/purchases/(:num)/disbursements', [PurchaseController::class, 'disburse'], $validate);
$routes->put('admin/disbursements/(:num)/status', [PurchaseController::class, 'changeDisbursement'], $validate);
$routes->post('admin/disbursements/(:num)/files', [PurchaseController::class, 'attachToDisbursement'], $validate);

$routes->get('partner/purchases', [PartnerPurchaseController::class, 'index'], ['filter' => 'auth:purchases.view_assigned']);
$routes->get('partner/purchases/(:num)', [PartnerPurchaseController::class, 'show'], ['filter' => 'auth:purchases.view_assigned']);
$routes->put('partner/purchases/(:num)/step', [PartnerPurchaseController::class, 'changeStep'], ['filter' => 'auth:purchases.update_assigned']);
$routes->post('partner/purchases/(:num)/files', [PartnerPurchaseController::class, 'attach'], ['filter' => 'auth:purchases.update_assigned']);
