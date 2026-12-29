<?php

namespace App\Modules\Categories\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\FileStore;
use App\Libraries\Slug;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Categories\DTO\CategoryData;
use App\Modules\Categories\Models\CategoryModel;
use CodeIgniter\HTTP\Files\UploadedFile;

final class CategoryService
{
    public function __construct(private readonly CategoryModel $categories, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(CategoryModel::class), AuditService::create());
    }

    /** @return list<array<string, mixed>> Catégories actives dont toute la hiérarchie est active */
    public function publicList(): array
    {
        $rows = array_column($this->categories->tree(), null, 'id');

        $visible = array_filter($rows, static function (array $row) use ($rows): bool {
            for ($node = $row; $node !== null; $node = $rows[$node['parent_id']] ?? null) {
                if ($node['status'] !== 'active') {
                    return false;
                }
            }

            return true;
        });

        return array_values(array_map(CategoryData::public(...), $visible));
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return array_map(CategoryData::admin(...), $this->categories->tree());
    }

    /** @return list<int> La catégorie et toutes ses sous-catégories visibles */
    public function branch(string $slug): array
    {
        $rows = $this->publicList();
        $root = array_column($rows, 'id', 'slug')[$slug] ?? throw ApiException::notFound('Catégorie introuvable.');

        return $this->descendants($root, $rows);
    }

    public function exists(int $id): bool
    {
        return in_array($id, array_column($this->all(), 'id'), true);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function add(array $data): array
    {
        $row         = $this->row($data, null);
        $row['slug'] = Slug::unique($row['name'], 150, fn (string $slug): bool => $this->categories->slugTaken($slug, null));
        $id          = $this->categories->add($row);
        $this->audit->record('category.created', 'category', $id, null, ['name' => $row['name']]);

        return $this->find($id);
    }

    /**
     * L'adresse publique (slug) ne change pas : les liens déjà partagés restent valables.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        $before = $this->find($id);
        $this->categories->change($id, $this->row($data, $id));
        $after = $this->find($id);
        $this->audit->record('category.updated', 'category', $id, $before, $after);

        return $after;
    }

    /** @return array<string, mixed> */
    public function setImage(int $id, UploadedFile $file): array
    {
        $before = $this->find($id);
        $this->categories->change($id, ['image_path' => FileStore::savePublicImage($file, 'categories')]);
        FileStore::deletePublicImage((string) $before['image_url']);

        return $this->find($id);
    }

    public function remove(int $id): void
    {
        $category = $this->find($id);

        if ($this->categories->isUsed($id)) {
            throw ApiException::conflict('Cette catégorie contient des produits ou des sous-catégories. Désactivez-la plutôt.');
        }

        $this->categories->erase($id);
        FileStore::deletePublicImage((string) $category['image_url']);
        $this->audit->record('category.deleted', 'category', $id, ['name' => $category['name']]);
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return array_column($this->all(), null, 'id')[$id] ?? throw ApiException::notFound('Catégorie introuvable.');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data, ?int $id): array
    {
        $parentId = Cast::int($data['parent_id']);

        if ($parentId !== null && ! $this->exists($parentId)) {
            throw ApiException::validation(['parent_id' => 'Catégorie parente introuvable.']);
        }

        if ($id !== null && $parentId !== null && in_array($parentId, $this->descendants($id, $this->all()), true)) {
            throw ApiException::validation(['parent_id' => 'Une catégorie ne peut pas être placée dans sa propre branche.']);
        }

        return [
            'parent_id'   => $parentId,
            'name'        => trim($data['name']),
            'description' => $data['description'],
            'sort_order'  => (int) $data['sort_order'],
            'status'      => $data['status'] ?? 'active',
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<int>
     */
    private function descendants(int $root, array $rows): array
    {
        $ids = [$root];

        for ($i = 0; $i < count($ids); $i++) {
            foreach ($rows as $row) {
                if ($row['parent_id'] === $ids[$i] && ! in_array($row['id'], $ids, true)) {
                    $ids[] = $row['id'];
                }
            }
        }

        return $ids;
    }
}
