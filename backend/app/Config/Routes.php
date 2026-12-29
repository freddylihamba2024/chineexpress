<?php

use App\Controllers\Api\V1\DocsController;
use App\Modules\Storefront\Controllers\PublicPageController;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Requêtes CORS préliminaires : traitées par le filtre « cors ».
$routes->options('api/(:any)', static fn () => service('response')->setStatusCode(204));

// Documentation interactive : jamais exposée en production.
if (ENVIRONMENT !== 'production') {
    $routes->get('api/docs', [DocsController::class, 'ui']);
    $routes->get('api/docs/openapi.json', [DocsController::class, 'spec']);
}

// Pages lues par les moteurs de recherche et les aperçus de liens (WhatsApp, Facebook).
$routes->get('sitemap.xml', [PublicPageController::class, 'sitemap']);
$routes->get('produits/(:segment)', [PublicPageController::class, 'product']);

// Chaque module déclare ses propres routes, préfixées par /api/v1.
$routes->group('api/v1', static function (RouteCollection $routes): void {
    foreach (glob(APPPATH . 'Modules/*/Config/Routes.php') ?: [] as $file) {
        require $file;
    }
});
