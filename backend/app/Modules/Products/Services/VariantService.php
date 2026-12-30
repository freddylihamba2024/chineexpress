<?php

namespace App\Modules\Products\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Products\DTO\ProductData;
use App\Modules\Products\Models\VariantModel;

/** Variantes d'un produit et leurs prix indicatifs. */
final class VariantService
{
    public function __construct(private readonly VariantModel $variants, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(VariantModel::class), AuditService::create());
    }

    /** Prix par pièce affiché au catalogue pour cette quantité ; null si la variante n'a pas de prix ou n'est plus en vente. */
    public function priceFor(int $productId, int $variantId, int $quantity): ?string
    {
        foreach ($this->listFor($productId, true) as $variant) {
            if ($variant['id'] === $variantId) {
                return self::priceOf($variant, $quantity);
            }
        }

        return null;
    }

    /**
     * Prix du palier atteint par cette quantité.
     *
     * @param array<string, mixed> $variant
     */
    public static function priceOf(array $variant, int $quantity): ?string
    {
        $price = $variant['indicative_price'];

        // Les paliers sont rangés par quantité croissante.
        foreach ($price === null ? [] : $variant['price_tiers'] as $tier) {
            if ($tier['min_quantity'] <= $quantity) {
                $price = $tier['unit_price'];
            }
        }

        return $price;
    }

    /** @return list<array<string, mixed>> */
    public function listFor(int $productId, bool $activeOnly = false): array
    {
        $rows  = $this->variants->listOf($productId, $activeOnly);
        $tiers = [];

        foreach ($this->variants->tiersOf(array_map(intval(...), array_column($rows, 'id'))) as $tier) {
            $tiers[$tier['variant_id']][] = $tier;
        }

        return array_map(static fn (array $row): array => ProductData::variant($row, $tiers[$row['id']] ?? []), $rows);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int Variante créée
     */
    public function add(int $productId, array $data): int
    {
        $id = $this->variants->add(['product_id' => $productId] + $this->row($data, null));
        $this->audit->record('variant.created', 'product_variant', $id, null, ['name' => $data['name'], 'price' => $data['indicative_price']]);

        return $id;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int Produit de la variante
     */
    public function update(int $id, array $data): int
    {
        $before = $this->find($id);
        $row    = $this->row($data, $id);
        $this->variants->change($id, $row);
        $this->audit->record(
            'variant.updated',
            'product_variant',
            $id,
            ['name' => $before['variant_name'], 'price' => $before['indicative_price'], 'is_active' => (int) $before['is_active']],
            ['name' => $row['variant_name'], 'price' => $row['indicative_price'], 'is_active' => $row['is_active']],
        );

        return (int) $before['product_id'];
    }

    /** @param list<int> $ids Variantes de ce produit */
    public function setImage(int $productId, array $ids, ?int $imageId): void
    {
        $this->variants->atomic(function () use ($productId, $ids, $imageId): void {
            $this->variants->setImage($productId, $ids, $imageId);
            $this->audit->record('variant.image_changed', 'product', $productId, null, ['variants' => $ids, 'image_id' => $imageId]);
        });
    }

    /**
     * Plus la quantité augmente, plus le prix unitaire baisse.
     *
     * @param array<int, array<string, mixed>> $tiers La clé sert à situer une erreur dans le formulaire
     *
     * @return int Produit de la variante
     */
    public function setPriceTiers(int $id, array $tiers): int
    {
        $variant = $this->find($id);

        if (! $this->variants->hasTierTable()) {
            throw ApiException::conflict('Les prix dégressifs attendent une mise à jour de la base de données.');
        }

        if ($tiers !== [] && $variant['indicative_price'] === null) {
            throw ApiException::conflict("Indiquez d'abord le prix de la variante.");
        }

        $quantity = (int) $variant['minimum_order_quantity'];
        $price    = $variant['indicative_price'];

        foreach ($tiers as $index => $tier) {
            if ((int) $tier['min_quantity'] <= $quantity) {
                throw ApiException::validation(["tiers.{$index}.min_quantity" => "La quantité doit être supérieure à {$quantity}."]);
            }

            if (Money::compare($tier['unit_price'], $price) >= 0) {
                throw ApiException::validation(["tiers.{$index}.unit_price" => "Le prix doit être inférieur à {$price}."]);
            }

            $quantity      = (int) $tier['min_quantity'];
            $price         = Money::of($tier['unit_price']);
            $tiers[$index] = ['min_quantity' => $quantity, 'unit_price' => $price];
        }

        $this->variants->atomic(function () use ($id, $tiers): void {
            $this->variants->replaceTiers($id, $tiers);
            $this->audit->record('variant.price_tiers_changed', 'product_variant', $id, null, ['tiers' => $tiers]);
        });

        return (int) $variant['product_id'];
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->variants->findVariant($id) ?? throw ApiException::notFound('Variante introuvable.');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data, ?int $id): array
    {
        $sku = Cast::text($data['sku']);

        if ($sku !== null && $this->variants->skuTaken($sku, $id)) {
            throw ApiException::validation(['sku' => 'Cette référence est déjà utilisée.']);
        }

        return [
            'sku'                    => $sku,
            'variant_name'           => trim($data['name']),
            'attributes'             => $data['attributes'],
            'indicative_price'       => $data['indicative_price'] === null ? null : Money::of($data['indicative_price']),
            'currency_code'          => ProductData::CURRENCY,
            'minimum_order_quantity' => Cast::int($data['minimum_order_quantity']) ?? 1,
            'weight_kg'              => $data['weight_kg'],
            'is_active'              => ($data['is_active'] ?? true) ? 1 : 0,
        ];
    }
}
