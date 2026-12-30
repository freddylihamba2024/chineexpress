import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { beforeEach, expect, it, vi } from 'vitest'
import { ProfitPanel } from '@/features/orders/components/ProfitPanel'
import type { OrderProfit } from '@/features/orders/types/staff'
import { get, post } from '@/services/request'

vi.mock('@/services/request', () => ({ get: vi.fn(), post: vi.fn(), remove: vi.fn() }))

const profit: OrderProfit = { received: '140.00', supplier_cost: '46.00', shipping_cost: '20.00', other_costs: '2.50', total_costs: '68.50', profit: '71.50', is_final: true, missing: [], costs: [{ id: 1, category: 'payment_fee', amount: '2.50', note: 'Mobile Money', created_by: 'Awa', created_at: '2026-12-29 10:00:00' }] }

function show(data: OrderProfit) {
  vi.mocked(get).mockResolvedValue(data)
  render(<QueryClientProvider client={new QueryClient()}><ProfitPanel orderId={7} /></QueryClientProvider>)
}

beforeEach(() => vi.clearAllMocks())

it('montre le gain, les coûts saisis, et permet d’en ajouter un', async () => {
  show(profit)
  expect(await screen.findByText(/71,50/)).toBeInTheDocument()
  expect(screen.getByText('Définitif')).toBeInTheDocument()
  expect(screen.getByText('Mobile Money · Awa')).toBeInTheDocument()

  vi.mocked(post).mockResolvedValue(profit)
  fireEvent.click(screen.getByRole('button', { name: 'Ajouter un coût' }))
  fireEvent.change(screen.getByLabelText('Type'), { target: { value: 'local_delivery' } })
  fireEvent.change(screen.getByLabelText('Montant (USD)'), { target: { value: '10,5' } })
  fireEvent.click(screen.getByRole('button', { name: 'Ajouter' }))
  await vi.waitFor(() => expect(post).toHaveBeenCalledWith('/admin/orders/7/costs', { category: 'local_delivery', amount: '10.5' }))
})

it('n’affiche pas de gain sans taux de change, et dit ce qui manque', async () => {
  show({ ...profit, supplier_cost: null, total_costs: null, profit: null, is_final: false, missing: ['Coût du transporteur à saisir'] })
  expect(await screen.findByText('Provisoire')).toBeInTheDocument()
  expect(screen.getAllByText('Inconnu')).toHaveLength(2)
  expect(screen.getByText('Coût du transporteur à saisir')).toBeInTheDocument()
})
