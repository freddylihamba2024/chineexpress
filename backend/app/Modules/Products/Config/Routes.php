<?php

use App\Modules\Products\Controllers\CatalogController;
use App\Modules\Products\Controllers\ProductController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('catalog/products', [CatalogController::class, 'index']);
$routes->get('catalog/products/(:segment)', [CatalogController::class, 'show']);

$create = ['filter' => 'auth:products.create'];
$update = ['filter' => 'auth:products.update'];

$routes->get('admin/products', [ProductController::class, 'index'], ['filter' => 'auth:products.view']);
$routes->get('admin/products/(:num)', [ProductController::class, 'show'], ['filter' => 'auth:products.view']);
$routes->post('admin/products', [ProductController::class, 'create'], $create);
$routes->put('admin/products/(:num)', [ProductController::class, 'update'], $update);
$routes->put('admin/products/(:num)/status', [ProductController::class, 'changeStatus'], $update);
$routes->put('admin/products/(:num)/attributes', [ProductController::class, 'attributes'], $update);
$routes->post('admin/products/(:num)/variants', [ProductController::class, 'addVariant'], $update);
$routes->put('admin/products/(:num)/variant-image', [ProductController::class, 'variantImage'], $update);
$routes->post('admin/products/(:num)/images', [ProductController::class, 'addImage'], $update);
$routes->post('admin/products/(:num)/sources', [ProductController::class, 'addSource'], $update);
$routes->delete('admin/products/(:num)/sources/(:num)', [ProductController::class, 'removeSource'], $update);
$routes->put('admin/variants/(:num)', [ProductController::class, 'updateVariant'], $update);
$routes->put('admin/variants/(:num)/price-tiers', [ProductController::class, 'priceTiers'], $update);
$routes->put('admin/product-images/(:num)', [ProductController::class, 'updateImage'], $update);
$routes->delete('admin/product-images/(:num)', [ProductController::class, 'removeImage'], $update);
