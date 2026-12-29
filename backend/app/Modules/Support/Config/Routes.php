<?php

use App\Modules\Support\Controllers\ConversationController;
use App\Modules\Support\Controllers\StaffConversationController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];
$reply    = ['filter' => 'auth:support.reply'];

$routes->get('me/conversations', [ConversationController::class, 'index'], $customer);
$routes->post('me/conversations', [ConversationController::class, 'create'], $customer);
$routes->get('me/conversations/(:num)', [ConversationController::class, 'show'], $customer);
$routes->post('me/conversations/(:num)/messages', [ConversationController::class, 'reply'], $customer);

$routes->get('admin/conversations', [StaffConversationController::class, 'index'], ['filter' => 'auth:support.view']);
$routes->get('admin/conversations/(:num)', [StaffConversationController::class, 'show'], ['filter' => 'auth:support.view']);
$routes->post('admin/conversations/(:num)/messages', [StaffConversationController::class, 'reply'], $reply);
$routes->put('admin/conversations/(:num)/assignment', [StaffConversationController::class, 'assign'], $reply);
$routes->put('admin/conversations/(:num)/status', [StaffConversationController::class, 'changeStatus'], $reply);
