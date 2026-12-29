<?php

use App\Modules\Attachments\Controllers\FileController;

/** @var CodeIgniter\Router\RouteCollection $routes */

$routes->get('files/(:num)', [FileController::class, 'show'], ['filter' => 'auth']);
