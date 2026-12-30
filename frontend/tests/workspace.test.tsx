import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { toBody } from '@/components/workspace/formBody'
import { RecordForm, type Field } from '@/components/workspace/RecordForm'
import { niceMax, salesBars } from '@/features/administration/salesSeries'
import { withRoles } from '@/features/administration/staffRoles'
import { homeOf } from '@/features/auth/home'
import { describeRule, quoteTotals } from '@/features/quotations/quoteTotals'
import { ApiError } from '@/services/apiError'
import { toCents } from '@/utils/money'

const price: Field = { name: 'price', label: 'Prix', type: 'amount', required: true }

describe('corps envoyé à l’API', () => {
  it('nettoie les montants, omet les champs vides et envoie les cases en 1 ou 0', () => {
    const { body, missing } = toBody([price, { name: 'note', label: 'Note' }, { name: 'ok', label: 'Ok', type: 'checkbox' }], [], { price: ' 1 250,5 ', note: ' ' }, {})
    expect(body).toEqual({ price: '1250.5', ok: 0 })
    expect(missing).toEqual({})
  })

  it('ignore les lignes sans prix, garde les identifiants et la position à l’écran', () => {
    const lines = { items: [{ id: '1', price: '' }, { id: '2', price: '3' }] }
    const { body, positions } = toBody([], [{ name: 'items', title: '', fields: [price], skipWithout: 'price' }], {}, lines)
    expect(body.items).toEqual([{ id: '2', price: '3' }])
    expect(positions.items).toEqual([1])
  })

  it('signale un champ obligatoire vide', () => {
    expect(toBody([price], [], {}, {}).missing).toHaveProperty('price')
  })
})

it('place l’erreur de l’API sur la bonne ligne du formulaire', async () => {
  const submit = vi.fn().mockRejectedValue(new ApiError({ status: 422, code: 'VALIDATION', message: 'Invalide', fields: { 'items.0.price': 'Prix trop bas.' } }))
  render(
    <QueryClientProvider client={new QueryClient()}>
      <RecordForm label="Envoyer" lists={[{ name: 'items', title: 'Articles', fields: [price], skipWithout: 'price' }]} rows={{ items: [{ price: '' }, { price: '1' }] }} submit={submit} />
    </QueryClientProvider>,
  )
  fireEvent.click(screen.getByRole('button', { name: 'Envoyer' }))
  expect(await screen.findByText('Prix trop bas.')).toBeInTheDocument()
  const [first, second] = screen.getAllByLabelText('Prix')
  expect(first).not.toHaveAttribute('aria-invalid', 'true')
  expect(second).toHaveAttribute('aria-invalid', 'true')
})

it('envoie chaque compte dans son espace', () => {
  expect(homeOf({ permissions: [] })).toBe('/compte')
  expect(homeOf({ permissions: ['inquiries.view_assigned', 'supplier_quotes.create'] })).toBe('/partenaire')
  expect(homeOf({ permissions: ['supplier_quotes.create', 'orders.view'] })).toBe('/admin')
})

describe('totaux d’un devis', () => {
  const items = [{ quantity: '10', unit_price: '5,00', supplier_quote_id: '7' }]

  it('ne compte jamais le transport et estime le coût en dollars', () => {
    const values = { service_fee: '4.50', other_fees: '', shipping_estimate: '90' }
    expect(quoteTotals(values, items, { 7: { price: '14.40', currency: 'CNY' } }, 7.2)).toEqual({ merchandise: 5000, fee: 450, expected: 0, total: 5450, cost: 2000 })
  })

  it('applique la règle des frais quand le champ est vide, jamais quand il vaut zéro', () => {
    const rule = { percent: '8', minimum: '10' }
    expect(quoteTotals({}, items, {}, null, rule)).toMatchObject({ fee: 1000, total: 6000 })
    expect(quoteTotals({ service_fee: '0' }, items, {}, null, rule)).toMatchObject({ fee: 0, expected: 1000 })
    expect(describeRule({ percent: '0', minimum: '0' })).toBeNull()
  })

  it('laisse le coût inconnu sans taux ou sans proposition', () => {
    expect(quoteTotals({}, items, { 7: { price: '14.40', currency: 'CNY' } }, null).cost).toBeNull()
    expect(quoteTotals({}, items, {}, 7.2).cost).toBeNull()
  })
})

it('garde les jours sans vente dans le rapport, et passe aux mois après 92 jours', () => {
  const series = [{ period: '2026-12-02', amount: '10.50', payments: 1 }]
  expect(salesBars({ from: '2026-12-01', to: '2026-12-03', series }).map(({ cents }) => cents)).toEqual([0, 1050, 0])
  expect(salesBars({ from: '2026-01-31', to: '2026-06-30', series: [] }).map(({ period }) => period)).toEqual(['2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06'])
  expect(niceMax(0)).toBe(100)
  expect(niceMax(26_000)).toBe(50_000)
})

it('sépare les rôles cochés des autres champs', () => {
  const role = (code: string) => ({ id: 1, code, name: code, description: null, editable: true, member_count: 1, permissions: [] })
  expect(withRoles({ email: 'a@example.test', ADMIN: 0, SALES_AGENT: 1 }, [role('ADMIN'), role('SALES_AGENT')])).toEqual({ email: 'a@example.test', roles: ['SALES_AGENT'] })
})

it('lit un montant négatif', () => {
  expect(toCents('-0.50')).toBe(-50)
  expect(toCents('-5.25')).toBe(-525)
})
