<?php

use App\Modules\Notifications\Controllers\NotificationController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('me/notifications', [NotificationController::class, 'index'], ['filter' => 'auth']);
$routes->get('me/notifications/unread-count', [NotificationController::class, 'unreadCount'], ['filter' => 'auth']);
$routes->post('me/notifications/read-all', [NotificationController::class, 'readAll'], ['filter' => 'auth']);
$routes->post('me/notifications/(:num)/read', [NotificationController::class, 'read'], ['filter' => 'auth']);
$routes->post('admin/notifications', [NotificationController::class, 'announce'], ['filter' => 'auth:customers.update']);
