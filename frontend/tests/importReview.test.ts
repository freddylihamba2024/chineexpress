import { expect, it } from 'vitest'
import { costFor, defaultPhotos, photosOf, priceRows, variantDrafts, variantsToSend } from '@/features/products/review'
import type { Pricing } from '@/features/products/types'

const tier = (min_quantity: number, cost_usd: string | null, unit_price: string | null) => ({ min_quantity, price: '1', currency: 'USD', cost_usd, unit_price })
const pricing = (...tiers: Pricing['tiers']): Pricing => ({ margin_percent: '30', categories: [], rounding: '0.05', cny_rate: null, cny_rate_at: null, cny_source: null, auto_rate: true, tiers })
const option = (name: string, value: string, image_url: string | null = null) => ({ name, value, image_url })

const variantNames = (options: Parameters<typeof variantDrafts>[0]) => variantDrafts(options).map(({ name }) => name)

it('combine les options en variantes, sans dépasser la limite', () => {
  expect(variantNames([option('Couleur', 'Noir'), option('Couleur', 'Blanc'), option('Taille', 'M'), option('Taille', 'L')])).toEqual(['Noir / M', 'Noir / L', 'Blanc / M', 'Blanc / L'])
  expect(variantNames([])).toEqual([])
  const many = ['A', 'B'].flatMap((name) => Array.from({ length: 10 }, (_, index) => option(name, `${name}${index}`)))
  expect(variantNames(many)).toEqual(Array.from({ length: 10 }, (_, index) => `A${index}`))
})

it('ne garde que des prix qui baissent quand la quantité augmente', () => {
  const rows = priceRows(pricing(tier(10, '0.21', '0.30'), tier(100, '0.20', '0.30'), tier(500, '0.15', '0.20')), 10)
  expect(rows).toEqual([{ min_quantity: '10', unit_price: '0.30' }, { min_quantity: '500', unit_price: '0.20' }])
})

it('laisse le prix vide quand il ne peut pas être calculé', () => {
  expect(priceRows(pricing(tier(2, null, null), tier(50, null, null)), 2)).toEqual([{ min_quantity: '2', unit_price: '' }])
  expect(priceRows(pricing(), 12)).toEqual([{ min_quantity: '12', unit_price: '' }])
})

it('retrouve le coût du palier et les photos sans doublon', () => {
  const tiers = pricing(tier(10, '3.80', '4.95'), tier(100, '3.20', '4.20'))
  expect([costFor(tiers, '5'), costFor(tiers, '99'), costFor(tiers, '100')]).toEqual(['3.80', '3.80', '3.20'])
  expect(photosOf({ images: [{ url: 'a' }, { url: 'b' }], options: [option('Couleur', 'Noir', 'b'), option('Couleur', 'Blanc', 'c')] })).toEqual(['a', 'b', 'c'])
})

it('garde la photo de chaque couleur, si elle est choisie', () => {
  const drafts = variantDrafts([option('Taille', 'M'), option('Couleur', 'Noir', 'n'), option('Couleur', 'Rouge', 'r')])
  expect(drafts).toEqual([{ name: 'M / Noir', image_url: 'n' }, { name: 'M / Rouge', image_url: 'r' }])
  expect(variantsToSend(drafts, ['n'])).toEqual([{ name: 'M / Noir', image_url: 'n' }, { name: 'M / Rouge' }])
})

it('propose les photos des variantes sans dépasser la limite', () => {
  const images = Array.from({ length: 20 }, (_, index) => ({ url: `p${index}` }))
  const colors = (count: number) => Array.from({ length: count }, (_, index) => option('Couleur', `c${index}`, `v${index}`))
  expect(defaultPhotos({ images, options: colors(2) })).toEqual([...images.slice(0, 8).map(({ url }) => url), 'v0', 'v1'])
  expect(defaultPhotos({ images, options: colors(30) })).toHaveLength(12)
  expect(defaultPhotos({ images, options: colors(30) })[0]).toBe('p0')
})
