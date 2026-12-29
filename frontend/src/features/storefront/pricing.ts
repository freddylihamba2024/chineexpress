import { toCents } from '@/utils/money'
import type { ProductVariant } from './types'

/** Prix unitaire en centimes pour cette quantité, ou null si le prix est sur devis. */
export function unitCents(variant: ProductVariant, quantity: number): number | null {
  if (variant.indicative_price === null) return null

  const tier = variant.price_tiers
    .filter(({ min_quantity }) => min_quantity <= quantity)
    .reduce<ProductVariant['price_tiers'][number] | null>(
      (best, current) => (best === null || current.min_quantity > best.min_quantity ? current : best),
      null,
    )

  return toCents(tier?.unit_price ?? variant.indicative_price)
}
