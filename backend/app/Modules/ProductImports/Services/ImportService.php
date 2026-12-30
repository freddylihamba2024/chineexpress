<?php

namespace App\Modules\ProductImports\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Libraries\FileStore;
use App\Libraries\RemoteImages;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\ProductImports\Connectors\ConnectorRegistry;
use App\Modules\ProductImports\DTO\ImportData;
use App\Modules\ProductImports\Enums\ImportStatus;
use App\Modules\ProductImports\Models\ImportJobModel;
use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Services\ProductService;
use Throwable;

/** Import depuis un autre site : page lue par l'extension ou lien collé, toujours relu avant d'entrer dans le catalogue. */
final class ImportService
{
    /** Identifiant du produit dans l'adresse de chaque plateforme. */
    private const EXTERNAL_ID = [
        'ALIBABA'    => '#[_/](\d+)\.html#',
        '1688'       => '#/offer/(\d+)\.html#',
        'ALIEXPRESS' => '#/item/(\d+)\.html#',
    ];

    public function __construct(
        private readonly ImportJobModel $jobs,
        private readonly ProductService $products,
        private readonly ReferenceService $references,
        private readonly ConnectorRegistry $connectors,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(ImportJobModel::class), ProductService::create(), ReferenceService::create(), new ConnectorRegistry(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $status, ?string $origin, ?string $search, int $page, int $perPage): array
    {
        $result         = $this->jobs->pageOfJobs($status, $origin, $search, $page, $perPage);
        $result['rows'] = array_map(ImportData::from(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        return ImportData::from($this->find($id));
    }

    /** @return array<string, mixed> */
    public function submit(string $url, int $actorId): array
    {
        ['platform_id' => $platformId, 'code' => $code, 'external_id' => $externalId] = $this->identify($url);

        [$extracted, $error] = $this->extract($code, $url);
        $id                  = $this->jobs->open($url, $platformId, $actorId, ImportStatus::NeedsReview->value, ['external_product_id' => $externalId] + $extracted, $error);
        $this->audit->record('import.submitted', 'catalog_import', $id, null, ['source_url' => $url]);

        return $this->details($id);
    }

    /**
     * Enregistre une page lue par l'extension. Rien n'entre dans le catalogue avant confirm().
     *
     * @param array<string, mixed> $page Voir ImportRules::CAPTURE et CAPTURE_LISTS
     *
     * @return array<string, mixed>
     */
    public function capture(array $page, int $actorId): array
    {
        $url      = $page['source_url'];
        $identity = $this->identify($url);
        $payload  = ['external_product_id' => $identity['external_id'], 'weight_kg' => self::kilograms($page['weight'])] + array_diff_key($page, ['source_url' => true]);

        $id = $this->jobs->open($url, $identity['platform_id'], $actorId, ImportStatus::NeedsReview->value, $payload, null);
        $this->audit->record('import.captured', 'catalog_import', $id, null, ['source_url' => $url]);

        return $this->details($id);
    }

    /**
     * Crée le produit relu, avec ses photos, variantes, prix et lien d'origine : tout, ou rien.
     *
     * @param array<string, mixed> $data Voir ImportRules::CONFIRM et CONFIRM_LISTS
     *
     * @return int Produit créé
     */
    public function confirm(int $id, array $data, CurrentUser $user): int
    {
        $job = $this->find($id);

        if ($job['status'] !== ImportStatus::NeedsReview->value) {
            throw self::alreadyClosed();
        }

        $page   = json_decode($job['raw_payload'] ?? '{}', true);
        $images = $this->saveImages(array_column($data['images'], 'url'), $page);

        try {
            return $this->jobs->atomic(function () use ($id, $job, $page, $data, $images, $user): int {
                $productId = $this->products->add($data, $user->id);
                $imageIds  = $this->products->attachImages($productId, $images, $data['name']);
                $this->products->setAttributes($productId, $data['attributes']);
                $this->addVariants($productId, $data, $imageIds);
                $this->products->addSource($productId, self::source($job['source_url'], $page));

                if ($data['publish']) {
                    $this->products->changeStatus($productId, ProductStatus::Published, $user);
                }

                $this->close($id, ImportStatus::Completed, $productId, null);

                return $productId;
            });
        } catch (Throwable $e) {
            array_map(FileStore::deletePublicImage(...), $images);

            throw $e;
        }
    }

    public function reject(int $id, string $reason): void
    {
        $this->find($id);
        $this->close($id, ImportStatus::Failed, null, $reason);
    }

    private function close(int $id, ImportStatus $status, ?int $productId, ?string $error): void
    {
        if (! $this->jobs->close($id, $status->value, $productId, $error)) {
            throw self::alreadyClosed();
        }

        $this->audit->record('import.closed', 'catalog_import', $id, null, ['status' => $status->value, 'product_id' => $productId]);
    }

    private static function alreadyClosed(): ApiException
    {
        return ApiException::conflict('Cet import est déjà traité.');
    }

    /**
     * Reconnaît la page et refuse un produit déjà importé.
     *
     * @return array{platform_id: int, code: string, external_id: ?string}
     */
    private function identify(string $url): array
    {
        $platformId = $this->references->platformIdForUrl($url);
        $code       = array_column($this->references->all()['platforms'], 'code', 'id')[$platformId];
        $externalId = self::externalId($code, $url);

        if (($product = $this->products->idFromSource($platformId, $externalId, $url)) !== null) {
            throw ApiException::conflict("Ce produit est déjà dans le catalogue (n° {$product}).");
        }

        if (($pending = $this->jobs->pendingIdFor($platformId, $externalId, $url)) !== null) {
            throw ApiException::conflict("Ce produit attend déjà votre relecture (import n° {$pending}).");
        }

        return ['platform_id' => $platformId, 'code' => $code, 'external_id' => $externalId];
    }

    /**
     * Copie les photos choisies sur notre serveur. Une photo inaccessible est ignorée : l'équipe pourra l'ajouter.
     *
     * @param list<string>         $urls
     * @param array<string, mixed> $page
     *
     * @return array<string, string> Adresse d'origine => adresse publique, dans l'ordre choisi
     */
    private function saveImages(array $urls, array $page): array
    {
        $known = [...array_column($page['images'] ?? [], 'url'), ...array_column($page['options'] ?? [], 'image_url')];

        if (array_diff($urls, $known) !== []) {
            throw ApiException::validation(['images' => 'Choisissez parmi les photos de cet import.']);
        }

        if (count($urls) > ProductService::MAX_IMAGES) {
            throw ApiException::validation(['images' => ProductService::MAX_IMAGES . ' photos au plus.']);
        }

        $contents = RemoteImages::download($urls);
        $saved    = [];

        foreach (array_unique($urls) as $url) {
            try {
                $saved[$url] = FileStore::savePublicImageContent($contents[$url] ?? '', 'products');
            } catch (ApiException) {
                log_message('warning', "Import : photo ignorée {url}", ['url' => $url]);
            }
        }

        return $saved;
    }

    /**
     * Toutes les variantes ont les mêmes prix ; la première ligne donne le prix de base et le minimum.
     *
     * @param array<string, mixed> $data
     * @param array<string, int>   $imageIds Adresse d'origine => photo enregistrée
     */
    private function addVariants(int $productId, array $data, array $imageIds): void
    {
        $base    = $data['tiers'][0] ?? null;
        $names   = array_unique(array_map(trim(...), array_column($data['variants'], 'name'))) ?: ['Standard'];
        $byImage = [];

        foreach ($names as $index => $name) {
            $variantId = $this->products->addVariant($productId, [
                'name'                   => $name,
                'sku'                    => null,
                'attributes'             => null,
                'indicative_price'       => $base['unit_price'] ?? null,
                'minimum_order_quantity' => $base['min_quantity'] ?? $data['minimum_order_quantity'],
                'weight_kg'              => $data['weight_kg'],
            ], array_diff_key($data['tiers'], [0 => true]));

            // Une photo non choisie, ou qui n'a pas pu être copiée, laisse la variante sans photo.
            if (($imageId = $imageIds[$data['variants'][$index]['image_url'] ?? ''] ?? null) !== null) {
                $byImage[$imageId][] = $variantId;
            }
        }

        foreach ($byImage as $imageId => $variantIds) {
            $this->products->setVariantImage($productId, $variantIds, $imageId);
        }
    }

    /**
     * @param array<string, mixed> $page
     *
     * @return array<string, mixed> Voir ProductService::addSource()
     */
    private static function source(string $url, array $page): array
    {
        $first = $page['tiers'][0] ?? null;
        // Les autres devises restent visibles dans l'import.
        $known = in_array($first['currency'] ?? null, ['CNY', 'USD'], true);

        return [
            'source_url'             => $url,
            'external_product_id'    => $page['external_product_id'] ?? null,
            'source_title'           => $page['title'] ?? null,
            'source_price'           => $known ? $first['price'] : null,
            'source_currency'        => $known ? $first['currency'] : null,
            'minimum_order_quantity' => $page['minimum_order_quantity'] ?? null,
        ];
    }

    /** « 0.35 kg », « 200 g », « 0.3千克 » → kilogrammes ; null si le texte n'est pas clair. */
    private static function kilograms(?string $weight): ?string
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(kgs?|千克|公斤|grams?|gr?|克)(?![a-z])/iu', (string) $weight, $match) !== 1) {
            return null;
        }

        $value = str_replace(',', '.', $match[1]);
        $grams = preg_match('/^(g|克)/iu', $match[2]) === 1;
        $kilos = bcdiv($value, $grams ? '1000' : '1', 3);

        return bccomp($kilos, '0', 3) > 0 && strlen($kilos) <= 11 ? $kilos : null;
    }

    /** @return array{array<string, mixed>, ?string} Données extraites, erreur */
    private function extract(string $code, string $url): array
    {
        $connector = $this->connectors->for($code);

        if ($connector === null) {
            return [[], null];
        }

        try {
            return [$connector->fetch($url), null];
        } catch (Throwable $e) {
            log_message('error', 'Import {code} : {type} {message}', ['code' => $code, 'type' => $e::class, 'message' => $e->getMessage()]);

            return [[], "L'extraction automatique a échoué. Complétez la fiche à la main."];
        }
    }

    private static function externalId(string $code, string $url): ?string
    {
        return isset(self::EXTERNAL_ID[$code]) && preg_match(self::EXTERNAL_ID[$code], $url, $match) === 1 ? $match[1] : null;
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->jobs->findJob($id) ?? throw ApiException::notFound('Import introuvable.');
    }
}
