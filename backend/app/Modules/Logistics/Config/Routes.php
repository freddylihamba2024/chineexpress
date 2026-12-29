<?php

use App\Modules\Logistics\Controllers\FreightController;
use App\Modules\Logistics\Controllers\ShipmentController;
use App\Modules\Logistics\Controllers\ShipmentGroupController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$view   = ['filter' => 'auth:shipments.view'];
$create = ['filter' => 'auth:shipments.create'];
$update = ['filter' => 'auth:shipments.update'];

$routes->get('freight/rates', [FreightController::class, 'rates']);
$routes->post('freight/estimate', [FreightController::class, 'estimate']);

$routes->get('me/orders/(:num)/shipments', [ShipmentController::class, 'mine'], ['filter' => 'auth:@CUSTOMER']);

$routes->get('admin/shipping-partners', [FreightController::class, 'partners'], $view);
$routes->post('admin/shipping-partners', [FreightController::class, 'addPartner'], $create);
$routes->put('admin/shipping-partners/(:num)', [FreightController::class, 'updatePartner'], $update);

$routes->get('admin/shipments', [ShipmentController::class, 'index'], $view);
$routes->get('admin/shipments/(:num)', [ShipmentController::class, 'show'], $view);
$routes->post('admin/orders/(:num)/shipments', [ShipmentController::class, 'create'], $create);
$routes->put('admin/shipments/(:num)', [ShipmentController::class, 'update'], $update);
$routes->post('admin/shipments/(:num)/events', [ShipmentController::class, 'track'], $update);
$routes->post('admin/shipments/(:num)/files', [ShipmentController::class, 'attach'], $update);
$routes->post('admin/shipments/(:num)/deliveries', [ShipmentController::class, 'planDelivery'], $update);
$routes->put('admin/deliveries/(:num)/status', [ShipmentController::class, 'changeDelivery'], $update);
$routes->post('admin/deliveries/(:num)/confirm', [ShipmentController::class, 'confirmDelivery'], $update);

$routes->get('admin/shipment-groups', [ShipmentGroupController::class, 'index'], $view);
$routes->get('admin/shipment-groups/(:num)', [ShipmentGroupController::class, 'show'], $view);
$routes->post('admin/shipment-groups', [ShipmentGroupController::class, 'create'], $create);
$routes->put('admin/shipment-groups/(:num)', [ShipmentGroupController::class, 'update'], $update);
$routes->put('admin/shipment-groups/(:num)/shipments/(:num)', [ShipmentGroupController::class, 'addShipment'], $update);
$routes->delete('admin/shipment-groups/(:num)/shipments/(:num)', [ShipmentGroupController::class, 'removeShipment'], $update);
$routes->post('admin/shipment-groups/(:num)/close', [ShipmentGroupController::class, 'close'], $update);
$routes->put('admin/shipment-groups/(:num)/status', [ShipmentGroupController::class, 'move'], $update);
$routes->post('admin/shipment-groups/(:num)/cancel', [ShipmentGroupController::class, 'cancel'], $update);
