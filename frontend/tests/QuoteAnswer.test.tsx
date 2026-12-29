import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { beforeEach, expect, it, vi } from 'vitest'
import { acceptQuote, rejectQuote } from '@/features/quotations/api/quotations'
import { QuoteAnswer } from '@/features/quotations/components/QuoteAnswer'
import type { Quote } from '@/features/quotations/types'
import { listAddresses } from '@/services/addresses'
import { ApiError } from '@/services/apiError'

vi.mock('@/features/quotations/api/quotations')
vi.mock('@/services/addresses')

const quote: Quote = {
  id: 7, quote_number: 'DEV-7', status: 'sent', inquiry_id: 1, inquiry_number: 'DOS-1', merchandise_subtotal: '100.00', service_fee: '10.00',
  other_fees: '0.00', total_amount: '110.00', shipping_estimate: '30.00', valid_until: null, sent_at: null, terms: null, payment_terms: null,
  estimated_delay_days: null, items: [],
}

const onAnswered = vi.fn()
const press = (name: string) => fireEvent.click(screen.getByRole('button', { name }))

beforeEach(() => {
  vi.resetAllMocks()
  vi.mocked(listAddresses).mockResolvedValue([
    { id: 3, label: null, recipient_name: 'Client', recipient_phone: '+243', address_line1: 'Avenue du Port', address_line2: null, landmark: null, postal_code: null, country_id: 1, city_id: 1, city: 'Goma', province_id: 1, province: null, address_type: 'delivery', is_default: true },
  ])
  render(
    <QueryClientProvider client={new QueryClient()}>
      <QuoteAnswer quote={quote} onAnswered={onAnswered} />
    </QueryClientProvider>,
  )
})

it('exige une adresse avant de confirmer la commande', async () => {
  vi.mocked(acceptQuote).mockResolvedValue({ id: 9, order_number: 'CMD-1', total_amount: '110.00' })
  press('Accepter le devis')
  expect(screen.getByRole('button', { name: 'Confirmer la commande' })).toBeDisabled()
  fireEvent.click(await screen.findByRole('radio'))
  press('Confirmer la commande')
  await waitFor(() => expect(onAnswered).toHaveBeenCalled())
  expect(acceptQuote).toHaveBeenCalledWith(7, { delivery_address_id: 3 })
})

it('exige un motif pour une révision', async () => {
  press('Demander une révision')
  expect(screen.getByRole('button', { name: 'Envoyer' })).toBeDisabled()
  fireEvent.change(screen.getByRole('textbox'), { target: { value: ' Moins cher ' } })
  press('Envoyer')
  await waitFor(() => expect(onAnswered).toHaveBeenCalled())
  expect(rejectQuote).toHaveBeenCalledWith(7, { wants_revision: true, reason: 'Moins cher' })
})

it('affiche le refus de l’API sans confirmer', async () => {
  vi.mocked(rejectQuote).mockRejectedValue(new ApiError({ status: 409, code: 'conflict', message: 'Ce devis a expiré.' }))
  press('Refuser')
  press('Confirmer le refus')
  expect(await screen.findByRole('alert')).toHaveTextContent('Ce devis a expiré.')
  expect(onAnswered).not.toHaveBeenCalled()
})
