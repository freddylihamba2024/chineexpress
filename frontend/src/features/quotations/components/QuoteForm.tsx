import { useQuery } from '@tanstack/react-query'
import type { Row } from '@/components/workspace/formBody'
import { Facts } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { getRates } from '@/services/reference'
import { formatMoney, formatUsd } from '@/utils/money'
import { quoteTotals, type Cost } from '../quoteTotals'
import type { StaffQuote } from '../types/staff'

interface QuoteFormProps {
  initial: Row
  items: Row[]
  costs: Record<string, Cost & { supplier: string }>
  /** Nom de chaque article demandé. */
  names: Record<string, string>
  label: string
  submit: (body: Record<string, unknown>) => Promise<StaffQuote>
  onDone?: (quote: StaffQuote) => unknown
}

export function QuoteForm({ initial, items, costs, names, label, submit, onDone }: QuoteFormProps) {
  const { data: rates } = useQuery({ queryKey: ['reference', 'rates'], queryFn: getRates, staleTime: 10 * 60_000 })
  const yuan = Number(rates?.find(({ quote_currency }) => quote_currency === 'CNY')?.rate) || null

  return (
    <RecordForm
      label={label}
      initial={initial}
      rows={{ items }}
      lists={[
        {
          name: 'items',
          title: 'Articles',
          help: 'Videz le prix d’un article pour ne pas le proposer.',
          skipWithout: 'unit_price',
          heading: (row) => {
            const cost = costs[row.supplier_quote_id ?? '']
            return (
              <>
                {names[row.inquiry_item_id ?? '']}
                <span className="block text-body-sm font-normal text-light-on-surface-variant">{cost ? `Coût : ${formatMoney(cost.price, cost.currency)} chez ${cost.supplier}` : 'Aucune proposition retenue'}</span>
              </>
            )
          },
          fields: [
            { name: 'description', label: 'Description pour le client', required: true },
            { name: 'quantity', label: 'Quantité', type: 'integer', required: true },
            { name: 'unit_price', label: 'Prix par pièce (USD)', type: 'amount', required: true },
          ],
        },
      ]}
      fields={[
        { name: 'service_fee', label: 'Frais de service (USD)', type: 'amount' },
        { name: 'other_fees', label: 'Autres frais (USD)', type: 'amount' },
        { name: 'shipping_estimate', label: 'Transport estimé (USD)', type: 'amount', hint: 'Indicatif, jamais dans le total.' },
        { name: 'estimated_delay_days', label: 'Délai estimé (jours)', type: 'integer' },
        { name: 'valid_until', label: 'Valable jusqu’au', type: 'date', hint: 'Vide : durée fixée dans les réglages.' },
        { name: 'payment_terms', label: 'Modalités de paiement', type: 'textarea' },
        { name: 'terms', label: 'Conditions', type: 'textarea' },
      ]}
      summary={(values, rows) => {
        const { merchandise, total, cost } = quoteTotals(values, rows.items ?? [], costs, yuan)
        return (
          <div className="rounded bg-soft-gray p-gutter-lg">
            <Facts
              rows={[
                ['Marchandise', formatUsd(merchandise)],
                ['Total hors transport', <strong key="total">{formatUsd(total)}</strong>],
                ['Coût fournisseur estimé', cost === null ? 'Inconnu' : formatUsd(cost)],
                ['Reste après achat', cost !== null && merchandise > 0 && (total < cost ? <strong key="loss" className="text-error">Vente à perte : {formatUsd(cost - total)}</strong> : formatUsd(total - cost))],
              ]}
            />
          </div>
        )
      }}
      submit={submit}
      {...(onDone && { onDone })}
    />
  )
}
