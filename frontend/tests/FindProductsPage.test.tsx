import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { expect, it, vi } from 'vitest'
import { FindProductsPage } from '@/features/products/pages/FindProductsPage'

const listImports = vi.hoisted(() => vi.fn())
vi.mock('@/features/products/api/products', () => ({ listImports }))

it('ouvre la recherche chez chaque fournisseur et montre les produits à relire', async () => {
  const row = { id: 7, source_url: 'https://www.alibaba.com/x', platform: 'Alibaba', status: 'needs_review', extracted: { title: 'Lampe LED', tiers: [{ min_quantity: 1, price: '4.5', currency: 'USD' }] }, requested_by: null, created_at: '2026-12-29 10:00:00' }
  listImports.mockResolvedValue({ rows: [row], total: 1, perPage: 20 })
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter><FindProductsPage /></MemoryRouter>
    </QueryClientProvider>,
  )

  // Sans mot-clé, rien à ouvrir.
  expect(screen.getByRole('button', { name: 'Chercher sur Alibaba' })).toBeDisabled()

  fireEvent.change(screen.getByLabelText('Produit recherché'), { target: { value: ' lampe & 太阳能 ' } })
  const query = 'lampe%20%26%20%E5%A4%AA%E9%98%B3%E8%83%BD'

  for (const [name, host] of [['Alibaba', 'www.alibaba.com'], ['AliExpress', 'www.aliexpress.com'], ['1688', 's.1688.com']]) {
    const link = screen.getByRole<HTMLAnchorElement>('link', { name: `Chercher sur ${name} (nouvel onglet)` })
    expect(new URL(link.href).host).toBe(host)
    expect(link.href).toContain(query)
    expect(link).toHaveAttribute('rel', 'noopener noreferrer')
  }

  expect(await screen.findByRole('link', { name: 'Lampe LED' })).toHaveAttribute('href', '/admin/imports/7')
  expect(screen.getByText(/4,5 USD/)).toBeInTheDocument()
})
