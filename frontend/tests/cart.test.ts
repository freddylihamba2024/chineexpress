import { beforeEach, expect, it, vi } from 'vitest'
import { inquiryMessage, itemErrors, toInquiryItem } from '@/features/storefront/inquiry'
import { addCustom, addProduct, clearCart, getCart, MAX_LINES, setQuantity } from '@/store/cart'

const lamp = { productId: 1, variantId: 2, slug: 'lampe', name: 'Lampe', variantName: null, imageUrl: null, quantity: 5 }
const custom = { name: 'Sac', referenceUrl: 'https://exemple.cn/1', note: 'Bleu', quantity: 3 }

beforeEach(clearCart)

it('regroupe le même modèle sur une seule ligne', () => {
  addProduct(lamp)
  addProduct(lamp)
  addProduct({ ...lamp, variantId: 3 })
  expect(getCart().map(({ quantity }) => quantity)).toEqual([10, 5])
})

it('refuse une ligne de plus que la limite de l’API', () => {
  for (let index = 0; index < MAX_LINES; index++) addCustom(custom)
  expect(addCustom(custom)).toBe(false)
  expect(getCart()).toHaveLength(MAX_LINES)
})

it('garde une quantité valide', () => {
  addProduct(lamp)
  setQuantity('1-2', Number.NaN)
  expect(getCart()[0]?.quantity).toBe(1)
})

it('ignore un panier enregistré illisible', async () => {
  localStorage.setItem('ce.cart', '[{"kind":"product","quantity":-1}]')
  vi.resetModules()
  const fresh = await import('@/store/cart')
  expect(fresh.getCart()).toEqual([])
})

it('prépare les articles pour l’API, sans prix', () => {
  addProduct(lamp)
  addCustom(custom)
  expect(getCart().map(toInquiryItem)).toEqual([
    { product_id: 1, variant_id: 2, quantity: 5 },
    { product_name: 'Sac', reference_url: 'https://exemple.cn/1', note: 'Bleu', quantity: 3 },
  ])
})

it('place la ville et le budget dans le message réservé à l’équipe', () => {
  expect(inquiryMessage({ city: 'Goma', budget: '', message: 'Urgent' })).toBe('Ville de livraison : Goma\nUrgent')
})

it('nomme l’article refusé par l’API', () => {
  addProduct(lamp)
  expect(itemErrors({ 'items.0.quantity': 'Quantité minimale : 10.' }, getCart())).toEqual(['Lampe : Quantité minimale : 10.'])
})
