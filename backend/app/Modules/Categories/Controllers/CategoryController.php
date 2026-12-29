<?php

namespace App\Modules\Categories\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Categories\Services\CategoryService;
use App\Modules\Categories\Validation\CategoryRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class CategoryController extends ApiController
{
    #[OA\Get(path: '/catalog/categories', operationId: 'listCategories', summary: 'Catégories du catalogue', tags: ['Catalogue'])]
    #[Reply('Category[]')]
    public function catalog(): ResponseInterface
    {
        return $this->respond(CategoryService::create()->publicList());
    }

    #[OA\Get(path: '/admin/categories', operationId: 'listAllCategories', summary: 'Toutes les catégories', tags: ['Catégories'])]
    #[Reply('AdminCategory[]')]
    public function index(): ResponseInterface
    {
        return $this->respond(CategoryService::create()->all());
    }

    #[OA\Post(path: '/admin/categories', operationId: 'addCategory', summary: 'Créer une catégorie', tags: ['Catégories'])]
    #[Body(CategoryRules::SAVE)]
    #[Reply('AdminCategory', 201)]
    public function create(): ResponseInterface
    {
        return $this->respond(CategoryService::create()->add($this->validated(CategoryRules::SAVE)), 201);
    }

    #[OA\Put(path: '/admin/categories/{id}', operationId: 'updateCategory', summary: 'Modifier une catégorie', tags: ['Catégories'])]
    #[Body(CategoryRules::SAVE)]
    #[Reply('AdminCategory')]
    public function update(string $id): ResponseInterface
    {
        return $this->respond(CategoryService::create()->update((int) $id, $this->validated(CategoryRules::SAVE)));
    }

    #[OA\Post(path: '/admin/categories/{id}/image', operationId: 'setCategoryImage', summary: "Remplacer l'image", tags: ['Catégories'])]
    #[Body(files: ['file'])]
    #[Reply('AdminCategory')]
    public function image(string $id): ResponseInterface
    {
        return $this->respond(CategoryService::create()->setImage((int) $id, $this->uploadedFile()));
    }

    #[OA\Delete(path: '/admin/categories/{id}', operationId: 'removeCategory', summary: 'Supprimer une catégorie vide', tags: ['Catégories'])]
    #[Reply]
    public function delete(string $id): ResponseInterface
    {
        CategoryService::create()->remove((int) $id);

        return $this->noContent();
    }
}
