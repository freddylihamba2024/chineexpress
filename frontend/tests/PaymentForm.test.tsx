import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import type { ComponentProps } from 'react'
import { MemoryRouter } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { cleanAmount, suggestedAmount } from '@/features/payments/amount'
import { declarePayment } from '@/features/payments/api/payments'
import { PaymentForm } from '@/features/payments/components/PaymentForm'
import type { Payment } from '@/features/payments/types'

vi.mock('@/features/payments/api/payments')

const field = (name: string) => screen.getByLabelText(name)
const change = (name: string, value: string) => fireEvent.change(field(name), { target: { value } })
const send = () => fireEvent.click(screen.getByRole('button', { name: 'Envoyer ma déclaration' }))

const show = (deposit: ComponentProps<typeof PaymentForm>['deposit'] = null) =>
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter>
        <PaymentForm
          orderId={9}
          remaining={{ merchandise: 48_000, shipping: 0 }}
          deposit={deposit}
          initialPurpose="shipping"
          methods={[{ id: 1, code: 'CASH', name: 'Espèces' }, { id: 2, code: 'MOBILE_MONEY', name: 'Mobile Money' }]}
          instructions={[{ payment_method: 'MOBILE_MONEY', label: 'M-Pesa', details: '000' }]}
          rate={2850}
        />
      </MemoryRouter>
    </QueryClientProvider>,
  )

beforeEach(() => {
  vi.resetAllMocks()
  vi.mocked(declarePayment).mockResolvedValue({ id: 4 } as Payment)
})

it('exige la référence, sauf en espèces', async () => {
  show()
  send()
  expect(await screen.findByText('Indiquez la référence de la transaction.')).toBeInTheDocument()
  fireEvent.click(field('Espèces'))
  send()
  await waitFor(() => expect(declarePayment).toHaveBeenCalled())
  expect(vi.mocked(declarePayment).mock.calls[0]![1]).toMatchObject({ purpose: 'merchandise', payment_method_id: '1', amount: '480.00', currency_code: 'USD' })
})

it('propose le montant en francs après un changement de devise', () => {
  show()
  change('Devise', 'CDF')
  expect(field('Montant payé')).toHaveValue('1368000')
})

it('ne parle d’acompte que s’il est accepté', () => {
  show()
  expect(screen.queryByText('Montant à régler')).not.toBeInTheDocument()
})

it('propose l’acompte, puis la totalité au choix', async () => {
  show({ percent: 50, cents: 24_000, message: null })
  expect(field('Montant payé')).toHaveValue('240,00')
  fireEvent.click(screen.getByRole('radio', { name: /^Totalité/ }))
  expect(field('Montant payé')).toHaveValue('480,00')
  fireEvent.click(field('Espèces'))
  send()
  await waitFor(() => expect(declarePayment).toHaveBeenCalled())
  expect(vi.mocked(declarePayment).mock.calls[0]![1]).not.toHaveProperty('part')
})

it('lit un montant écrit à la française et ne dépasse pas le reste en francs', () => {
  expect(cleanAmount('1 368 000,50')).toBe('1368000.50')
  expect(suggestedAmount(101, 'CDF', 2850)).toBe('2878')
})
