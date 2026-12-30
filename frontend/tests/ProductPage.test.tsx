import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, within } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { getContact, getProduct, searchCatalog } from '@/features/storefront/api/storefront'
import { ProductPage } from '@/features/storefront/pages/ProductPage'
import type { Product, ProductVariant } from '@/features/storefront/types'
import { variantOptions } from '@/utils/variantOptions'
import { clearCart, getCart } from '@/store/cart'

vi.mock('@/features/storefront/api/storefront')
vi.mock('@/services/reference', () => ({ getRates: () => Promise.resolve([]) }))
vi.stubGlobal('IntersectionObserver', class { observe() {} disconnect() {} })

const variant = (id: number, name: string, extra: Partial<ProductVariant> = {}): ProductVariant => ({
  id, name, image_id: null, sku: null, attributes: null, indicative_price: '21.00', minimum_order_quantity: 10, weight_kg: '0.580',
  price_tiers: [{ min_quantity: 50, unit_price: '19.50' }], ...extra,
})

const jacket = (variants: ProductVariant[]): Product => ({
  id: 1, name: 'Veste', slug: 'veste', short_description: null, description: 'Une veste.', brand: null, images: [], available: true,
  category: { id: 3, name: 'Mode', slug: 'mode' }, attributes: [{ name: 'Matière', value: 'Polyester' }], variants,
})

function show(product: Product) {
  vi.mocked(getProduct).mockResolvedValue(product)
  vi.mocked(getContact).mockResolvedValue({ phone: null, whatsapp: null, email: null, address: null })
  vi.mocked(searchCatalog).mockResolvedValue({ rows: [], page: 1, perPage: 6, total: 0 })
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter initialEntries={['/produits/veste']}>
        <Routes><Route path="/produits/:slug" element={<ProductPage />} /></Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeEach(clearCart)

it('sépare « Noir / M » en couleur et taille, et ajoute la bonne variante', async () => {
  show(jacket([variant(1, 'Noir / M'), variant(2, 'Noir / L'), variant(3, 'Rouge / L')]))

  const colors = await screen.findByRole('group', { name: /Couleur/ })
  fireEvent.click(within(colors).getByRole('radio', { name: 'Rouge' }))

  const sizes = screen.getByRole('group', { name: /Taille/ })
  expect(within(sizes).getByRole('radio', { name: 'L' })).toBeChecked()
  expect(within(sizes).getByRole('radio', { name: 'M' })).toBeDisabled()

  fireEvent.click(screen.getByRole('button', { name: 'Ajouter à ma demande de devis' }))
  expect(getCart()).toMatchObject([{ variantId: 3, variantName: 'Rouge / L', quantity: 10 }])
})

it('montre la photo de la couleur choisie et la garde dans le panier', async () => {
  const image = (id: number, is_primary = false) => ({ id, url: `/media/${id}.png`, alt_text: null, is_primary })
  show({ ...jacket([variant(1, 'Noir / M', { image_id: 11 }), variant(2, 'Rouge / M', { image_id: 12 }), variant(3, 'Rouge / L', { image_id: 12 })]), images: [image(12, true), image(10), image(11)] })

  // Départ : la variante de la photo principale.
  expect(await screen.findByRole('radio', { name: 'Rouge' })).toBeChecked()
  expect(screen.getByRole('radio', { name: 'M' }).closest('label')?.querySelector('img')).toBeNull()

  fireEvent.click(screen.getByRole('radio', { name: 'Noir' }))
  expect(screen.getByRole('button', { name: 'Photo 3' })).toHaveAttribute('aria-pressed', 'true')
  fireEvent.click(screen.getByRole('button', { name: 'Ajouter au devis' }))
  expect(getCart()).toMatchObject([{ variantId: 1, imageUrl: '/media/11.png' }])
})

it('affiche les paliers et le poids', async () => {
  show(jacket([variant(1, 'Standard')]))
  expect(await screen.findByText('10 à 49 pièces')).toBeInTheDocument()
  expect(screen.getByText('50 pièces et plus')).toBeInTheDocument()
  expect(screen.getByText('580 g par pièce')).toBeInTheDocument()
  expect(screen.queryByRole('radio')).not.toBeInTheDocument()
})

it('reste utilisable sans prix ni variante', async () => {
  show(jacket([]))
  expect(await screen.findByText('Prix et disponibilité sur devis')).toBeInTheDocument()
  fireEvent.click(screen.getByRole('button', { name: 'Ajouter au devis' }))
  expect(getCart()).toMatchObject([{ variantId: null, quantity: 1 }])
})

it('garde une seule liste quand les noms ne se séparent pas, et préfère les options saisies', () => {
  expect(variantOptions([variant(1, 'Lot / 10'), variant(2, 'Grand')]).groups).toEqual([{ name: 'Modèle', values: ['Lot / 10', 'Grand'] }])
  expect(variantOptions([variant(1, 'A', { attributes: { Puissance: '20 W' } }), variant(2, 'B', { attributes: { Puissance: '50 W' } })]).groups).toEqual([{ name: 'Puissance', values: ['20 W', '50 W'] }])
})
