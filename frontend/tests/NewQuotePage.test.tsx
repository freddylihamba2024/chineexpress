import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { expect, it, vi } from 'vitest'
import { NewQuotePage } from '@/features/quotations/pages/NewQuotePage'

const { get, post } = vi.hoisted(() => ({ get: vi.fn(), post: vi.fn() }))
vi.mock('@/services/request', async (original) => ({ ...(await original<object>()), get, post }))
vi.mock('@/services/reference', () => ({ getRates: () => Promise.resolve([]), orderMinimumQuery: { queryKey: ['minimum'], queryFn: () => Promise.resolve({ amount: '2000.00' }) } }))

const item = (id: number, product_name: string, quantity: number, shown_price: string | null, catalog_price: string | null) =>
  ({ id, product_slug: null, image_url: null, product_name, reference_url: null, quantity, specifications: null, note: null, shown_price, catalog_price })

it('préremplit les prix vus par le client et signale une hausse', async () => {
  get.mockImplementation((url: string) => Promise.resolve(url.endsWith('/service-fee') ? { percent: '8', minimum: '10.00' } : {
    id: 4, inquiry_number: 'DOS-4', status: 'submitted', customer_name: 'Grâce', supplier_quotes: null, files: [],
    items: [item(1, 'Lampe', 100, '8.50', '9.10'), item(2, 'Sac', 20, null, '14.50'), item(3, 'Tissu', 5, null, null)],
  }))
  post.mockResolvedValue({ id: 9 })
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter initialEntries={['/admin/devis/nouveau?demande=4']}><NewQuotePage /></MemoryRouter>
    </QueryClientProvider>,
  )

  const prices = await screen.findAllByLabelText<HTMLInputElement>('Prix par pièce (USD)')
  expect(prices.map(({ value }) => value)).toEqual(['8.50', '14.50', ''])
  expect(screen.getByText(/Prix vu par le client : 8,50/)).toBeInTheDocument()
  expect(screen.getByText(/Prix actuel du catalogue : 14,50/)).toBeInTheDocument()
  expect(screen.getByText('Prix vu par le client : aucun enregistré')).toBeInTheDocument()
  // Seul le prix réellement vu entre dans l'estimation du client.
  expect(screen.getByText('Estimation vue par le client').parentElement).toHaveTextContent('850,00')
  expect(screen.queryByText(/de plus par pièce/)).not.toBeInTheDocument()

  fireEvent.change(prices[0]!, { target: { value: '9,00' } })
  expect(screen.getByText(/0,50.*de plus par pièce/)).toBeInTheDocument()

  // Sous le minimum par commande.
  expect(await screen.findByText(/1\s190,00.*minimum 2\s000,00/)).toBeInTheDocument()

  // 8 % de 1 190 $, sans rien saisir.
  const fee = screen.getByText('Frais de service').parentElement
  expect(fee).toHaveTextContent('95,20')
  fireEvent.change(screen.getByLabelText(/Frais de service \(USD\)/), { target: { value: '60' } })
  expect(fee).toHaveTextContent(/60,00.*au lieu de 95,20/)
  fireEvent.change(screen.getByLabelText(/Motif si vous réduisez un prix/), { target: { value: 'Client fidèle' } })
  fireEvent.click(screen.getByRole('button', { name: 'Enregistrer le brouillon' }))
  await waitFor(() => expect(post).toHaveBeenCalled())
  expect(post.mock.calls[0]).toEqual(['/admin/quotes', {
    inquiry_id: 4,
    service_fee: '60',
    fee_reason: 'Client fidèle',
    items: [
      { inquiry_item_id: '1', description: 'Lampe', quantity: '100', unit_price: '9.00' },
      { inquiry_item_id: '2', description: 'Sac', quantity: '20', unit_price: '14.50' },
    ],
  }])
})
