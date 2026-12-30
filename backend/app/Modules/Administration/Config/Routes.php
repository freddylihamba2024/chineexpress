<?php

use App\Modules\Administration\Controllers\ActivityLogController;
use App\Modules\Administration\Controllers\DashboardController;
use App\Modules\Administration\Controllers\HealthController;
use App\Modules\Administration\Controllers\ReferenceController;
use App\Modules\Administration\Controllers\SettingController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('health', [HealthController::class, 'show']);

$routes->get('reference', [ReferenceController::class, 'index']);
$routes->get('reference/provinces', [ReferenceController::class, 'provinces']);
$routes->get('reference/cities', [ReferenceController::class, 'cities']);
$routes->get('reference/exchange-rates', [ReferenceController::class, 'exchangeRates']);
$routes->get('reference/contact', [ReferenceController::class, 'contact']);
$routes->get('reference/order-minimum', [ReferenceController::class, 'orderMinimum']);

$routes->get('me/dashboard', [DashboardController::class, 'customer'], ['filter' => 'auth:@CUSTOMER']);
$routes->get('partner/dashboard', [DashboardController::class, 'partner'], ['filter' => 'auth:inquiries.view_assigned']);
$routes->get('admin/dashboard', [DashboardController::class, 'admin'], ['filter' => 'auth']);
$routes->get('admin/reports/sales', [DashboardController::class, 'sales'], ['filter' => 'auth:payments.view']);

$routes->get('admin/activity-logs', [ActivityLogController::class, 'index'], ['filter' => 'auth:audit.view']);

$routes->get('admin/settings', [SettingController::class, 'index'], ['filter' => 'auth:settings.view']);
$routes->put('admin/settings/contact', [SettingController::class, 'contact'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/legal', [SettingController::class, 'legal'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/payment-instructions', [SettingController::class, 'paymentInstructions'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/deposit', [SettingController::class, 'deposit'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/quote-validity', [SettingController::class, 'quoteValidity'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/service-fee', [SettingController::class, 'serviceFee'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/order-minimum', [SettingController::class, 'orderMinimum'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/transport-payment', [SettingController::class, 'transportPayment'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/freight-rates', [SettingController::class, 'freightRates'], ['filter' => 'auth:settings.update']);
$routes->put('admin/settings/import-pricing', [SettingController::class, 'importPricing'], ['filter' => 'auth:settings.update']);
$routes->get('admin/exchange-rates', [SettingController::class, 'exchangeRates'], ['filter' => 'auth:settings.view']);
$routes->post('admin/exchange-rates', [SettingController::class, 'addExchangeRate'], ['filter' => 'auth:settings.update']);
$routes->post('admin/exchange-rates/refresh', [SettingController::class, 'refreshYuan'], ['filter' => 'auth:settings.update']);
$routes->post('admin/provinces', [ReferenceController::class, 'addProvince'], ['filter' => 'auth:settings.update']);
$routes->post('admin/cities', [ReferenceController::class, 'addCity'], ['filter' => 'auth:settings.update']);
