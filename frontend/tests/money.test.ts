import { expect, it } from 'vitest'
import { unitCents } from '@/features/storefront/pricing'
import type { ProductVariant } from '@/features/storefront/types'
import { toCents } from '@/utils/money'

const variant: ProductVariant = {
  id: 1,
  name: 'Standard',
  sku: null, image_id: null, attributes: null, weight_kg: null,
  indicative_price: '14.50',
  minimum_order_quantity: 5,
  price_tiers: [
    { min_quantity: 50, unit_price: '12.90' },
    { min_quantity: 200, unit_price: '11.80' },
  ],
}

it.each([
  ['14.50', 1450],
  ['7', 700],
  ['0.1', 10],
  ['1234567.89', 123456789],
])('convertit %s en centimes', (amount, cents) => {
  expect(toCents(amount)).toBe(cents)
})

it.each([
  [5, 1450],
  [49, 1450],
  [50, 1290],
  [199, 1290],
  [200, 1180],
])('applique le palier de %i pièces', (quantity, cents) => {
  expect(unitCents(variant, quantity)).toBe(cents)
})

it('laisse le prix sur devis quand il est inconnu', () => {
  expect(unitCents({ ...variant, indicative_price: null }, 50)).toBeNull()
})
