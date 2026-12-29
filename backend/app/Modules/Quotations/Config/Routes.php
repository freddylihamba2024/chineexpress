<?php

use App\Modules\Quotations\Controllers\InquiryController;
use App\Modules\Quotations\Controllers\MyInquiryController;
use App\Modules\Quotations\Controllers\MyQuoteController;
use App\Modules\Quotations\Controllers\PartnerInquiryController;
use App\Modules\Quotations\Controllers\QuoteController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$customer = ['filter' => 'auth:@CUSTOMER'];

$routes->get('me/inquiries', [MyInquiryController::class, 'index'], $customer);
$routes->post('me/inquiries', [MyInquiryController::class, 'create'], $customer);
$routes->get('me/inquiries/(:num)', [MyInquiryController::class, 'show'], $customer);
$routes->post('me/inquiries/(:num)/files', [MyInquiryController::class, 'attach'], $customer);
$routes->post('me/inquiries/(:num)/cancel', [MyInquiryController::class, 'cancel'], $customer);

$routes->get('me/quotes', [MyQuoteController::class, 'index'], $customer);
$routes->get('me/quotes/(:num)', [MyQuoteController::class, 'show'], $customer);
$routes->post('me/quotes/(:num)/accept', [MyQuoteController::class, 'accept'], $customer);
$routes->post('me/quotes/(:num)/reject', [MyQuoteController::class, 'reject'], $customer);

$routes->get('admin/inquiries', [InquiryController::class, 'index'], ['filter' => 'auth:inquiries.view']);
$routes->get('admin/inquiries/(:num)', [InquiryController::class, 'show'], ['filter' => 'auth:inquiries.view']);
$routes->put('admin/inquiries/(:num)/assignment', [InquiryController::class, 'assign'], ['filter' => 'auth:inquiries.update']);
$routes->put('admin/inquiries/(:num)/status', [InquiryController::class, 'changeStatus'], ['filter' => 'auth:inquiries.update']);

// Un partenaire a supplier_quotes.create : la permission de lecture complète le réserve à l'équipe RDC.
$routes->post('admin/inquiries/(:num)/supplier-quotes', [InquiryController::class, 'addSupplierQuote'], ['filter' => 'auth:supplier_quotes.view,supplier_quotes.create']);
$routes->post('admin/supplier-quotes/(:num)/files', [InquiryController::class, 'attach'], ['filter' => 'auth:supplier_quotes.view,supplier_quotes.create']);
$routes->put('admin/supplier-quotes/(:num)/status', [InquiryController::class, 'decide'], ['filter' => 'auth:supplier_quotes.validate']);

$routes->get('admin/quotes', [QuoteController::class, 'index'], ['filter' => 'auth:quotes.view']);
$routes->get('admin/quotes/service-fee', [QuoteController::class, 'serviceFee'], ['filter' => 'auth:quotes.view']);
$routes->get('admin/quotes/(:num)', [QuoteController::class, 'show'], ['filter' => 'auth:quotes.view']);
$routes->post('admin/quotes', [QuoteController::class, 'create'], ['filter' => 'auth:quotes.create']);
$routes->put('admin/quotes/(:num)', [QuoteController::class, 'update'], ['filter' => 'auth:quotes.update']);
$routes->post('admin/quotes/(:num)/send', [QuoteController::class, 'send'], ['filter' => 'auth:quotes.validate']);
$routes->post('admin/quotes/(:num)/withdraw', [QuoteController::class, 'withdraw'], ['filter' => 'auth:quotes.validate']);

$routes->get('partner/inquiries', [PartnerInquiryController::class, 'index'], ['filter' => 'auth:inquiries.view_assigned']);
$routes->get('partner/inquiries/(:num)', [PartnerInquiryController::class, 'show'], ['filter' => 'auth:inquiries.view_assigned']);
$routes->post('partner/inquiries/(:num)/issues', [PartnerInquiryController::class, 'reportIssue'], ['filter' => 'auth:inquiries.view_assigned']);
$routes->post('partner/inquiries/(:num)/supplier-quotes', [PartnerInquiryController::class, 'propose'], ['filter' => 'auth:supplier_quotes.create']);
$routes->post('partner/supplier-quotes/(:num)/files', [PartnerInquiryController::class, 'attach'], ['filter' => 'auth:supplier_quotes.create']);
