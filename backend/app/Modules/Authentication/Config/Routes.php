<?php

use App\Modules\Authentication\Controllers\AuthController;
use App\Modules\Authentication\Controllers\MeController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->post('auth/register', [AuthController::class, 'register']);
$routes->post('auth/login', [AuthController::class, 'login']);
$routes->post('auth/refresh', [AuthController::class, 'refresh']);
$routes->post('auth/logout', [AuthController::class, 'logout']);
$routes->post('auth/password/forgot', [AuthController::class, 'forgotPassword']);
$routes->post('auth/password/reset', [AuthController::class, 'resetPassword']);

$routes->get('me', [MeController::class, 'show'], ['filter' => 'auth']);
$routes->put('me', [MeController::class, 'update'], ['filter' => 'auth']);
$routes->post('me/email/code', [MeController::class, 'sendEmailCode'], ['filter' => 'auth']);
$routes->post('me/email/verify', [MeController::class, 'verifyEmail'], ['filter' => 'auth']);
$routes->post('me/phone/code', [MeController::class, 'sendPhoneCode'], ['filter' => 'auth']);
$routes->post('me/phone/verify', [MeController::class, 'verifyPhone'], ['filter' => 'auth']);
$routes->put('me/password', [MeController::class, 'changePassword'], ['filter' => 'auth']);
