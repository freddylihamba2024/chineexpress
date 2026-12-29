import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { getProduct } from '@/features/storefront/api/storefront'
import { CartPage } from '@/features/storefront/pages/CartPage'
import { addCustom, addProduct, clearCart } from '@/store/cart'

vi.mock('@/features/storefront/api/storefront')
vi.mock('@/services/reference', () => ({ getRates: () => Promise.resolve([]), orderMinimumQuery: { queryKey: ['minimum'], queryFn: () => Promise.resolve({ amount: '100.00' }) } }))

function show(quantity: number) {
  vi.mocked(getProduct).mockResolvedValue({ variants: [{ id: 2, indicative_price: '10.00', minimum_order_quantity: 1, price_tiers: [] }] } as never)
  addProduct({ productId: 1, variantId: 2, slug: 'lampe', name: 'Lampe', variantName: null, imageUrl: null, quantity })
  render(<QueryClientProvider client={new QueryClient()}><MemoryRouter><CartPage /></MemoryRouter></QueryClientProvider>)
}

beforeEach(clearCart)

it('bloque un panier sous le minimum et dit ce qui manque', async () => {
  show(4)
  expect(await screen.findByText(/Ajoutez encore/)).toHaveTextContent('60,00')
  expect(screen.getByRole('button', { name: 'Demander un devis' })).toBeDisabled()
})

it('laisse passer au minimum exact', async () => {
  show(10)
  expect(await screen.findByRole('link', { name: 'Demander un devis' })).toBeInTheDocument()
  expect(await screen.findByText('Minimum par commande')).toBeInTheDocument()
  expect(screen.queryByText(/Ajoutez encore/)).not.toBeInTheDocument()
})

it('laisse passer un article sans prix : le montant se vérifie au devis', async () => {
  addCustom({ name: 'Sac', referenceUrl: null, note: null, quantity: 1 })
  show(1)
  expect(await screen.findByText('Minimum par commande')).toBeInTheDocument()
  expect(await screen.findByRole('link', { name: 'Demander un devis' })).toBeInTheDocument()
})
