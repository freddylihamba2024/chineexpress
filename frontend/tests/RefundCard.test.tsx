import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { expect, it } from 'vitest'
import { RefundCard } from '@/features/payments/components/RefundCard'

const refund = { id: 1, payment_id: 2, payment_number: 'PAY-2', order_id: 3, order_number: 'CMD-3', amount: '20.00', currency_code: 'USD', reason: 'Doublon', status: 'requested', external_reference: null, requested_by: 'Awa', requested_by_id: 5, processed_by: null, created_at: '2026-12-29 10:00:00' }

function show(userId: number) {
  const client = new QueryClient()
  client.setQueryData(['session'], { id: userId, permissions: ['payments.validate'] })
  render(<QueryClientProvider client={client}><MemoryRouter><RefundCard refund={refund} /></MemoryRouter></QueryClientProvider>)
}

it('ne propose pas au demandeur d’approuver son propre remboursement', () => {
  show(5)
  expect(screen.queryByRole('button', { name: 'Approuver' })).not.toBeInTheDocument()
  expect(screen.getByRole('button', { name: 'Refuser' })).toBeInTheDocument()
  expect(screen.getByText('Une autre personne doit approuver votre demande.')).toBeInTheDocument()
})

it('laisse un collègue approuver', () => {
  show(6)
  expect(screen.getByRole('button', { name: 'Approuver' })).toBeInTheDocument()
})
