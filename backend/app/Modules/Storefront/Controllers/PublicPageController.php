<?php

namespace App\Modules\Storefront\Controllers;

use App\Exceptions\ApiException;
use App\Modules\Storefront\Services\PublicPageService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/** Pages publiques servies hors de l'API. */
final class PublicPageController extends Controller
{
    public function sitemap(): ResponseInterface
    {
        return $this->response->setContentType('application/xml')->setBody(PublicPageService::create()->sitemap());
    }

    /** L'interface React, avec le titre et l'image du produit déjà présents dans la page. */
    public function product(string $slug): ResponseInterface
    {
        $pages = PublicPageService::create();

        try {
            return $this->response->setBody($pages->product($slug));
        } catch (ApiException $exception) {
            // L'interface affiche elle-même « Produit introuvable ».
            return $this->response->setStatusCode($exception->getCode() ?: 404)->setBody($pages->missing());
        }
    }
}
