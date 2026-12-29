<?php

use App\Modules\Users\Controllers\RoleController;
use App\Modules\Users\Controllers\StaffController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('admin/users', [StaffController::class, 'index'], ['filter' => 'auth:users.view']);
// La permission dépend du dossier à confier : voir StaffService::candidates().
$routes->get('admin/staff-options', [StaffController::class, 'options'], ['filter' => 'auth']);
$routes->post('admin/users', [StaffController::class, 'create'], ['filter' => 'auth:users.create']);
$routes->put('admin/users/(:num)/status', [StaffController::class, 'changeStatus'], ['filter' => 'auth:users.update']);
$routes->put('admin/users/(:num)/roles', [StaffController::class, 'changeRoles'], ['filter' => 'auth:users.update']);
$routes->get('admin/roles', [RoleController::class, 'index'], ['filter' => 'auth:roles.view']);
$routes->put('admin/roles/(:num)/permissions', [RoleController::class, 'changePermissions'], ['filter' => 'auth:roles.update']);
