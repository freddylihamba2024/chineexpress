import { useQuery } from '@tanstack/react-query'
import type { Row } from '@/components/workspace/formBody'
import { Facts } from '@/components/workspace/parts'
import { PageState } from '@/components/shared/PageState'
import { RecordForm } from '@/components/workspace/RecordForm'
import { getRates, orderMinimumQuery } from '@/services/reference'
import { get } from '@/services/request'
import { formatMoney, formatUsd, toCents } from '@/utils/money'
import { describeRule, priceGap, quoteTotals, shownTotal, type Cost, type FeeRule, type Reference } from '../quoteTotals'
import type { StaffQuote } from '../types/staff'

interface QuoteFormProps {
  initial: Row
  items: Row[]
  costs: Record<string, Cost & { supplier: string }>
  /** Nom de chaque article demandé. */
  names: Record<string, string>
  /** Prix de départ de chaque article demandé, s'il en a un. */
  references: Record<string, Reference>
  label: string
  submit: (body: Record<string, unknown>) => Promise<StaffQuote>
  onDone?: (quote: StaffQuote) => unknown
}

function PriceReference({ price, reference }: { price: string | undefined; reference: Reference | undefined }) {
  if (!reference) return <span className="block text-body-sm font-normal text-light-on-surface-variant">Prix vu par le client : aucun enregistré</span>

  const gap = priceGap(price, reference)
  return (
    <span className="block text-body-sm font-normal text-light-on-surface-variant">
      {reference.shown ? 'Prix vu par le client' : 'Prix actuel du catalogue'} : {formatUsd(toCents(reference.price))} pour {reference.quantity} pièce{reference.quantity > 1 ? 's' : ''}
      {gap !== null && gap !== 0 && (
        <strong className={gap > 0 ? 'block text-error' : 'block text-express-orange-text'}>{formatUsd(Math.abs(gap))} {gap > 0 ? 'de plus' : 'de moins'} par pièce</strong>
      )}
    </span>
  )
}

export function QuoteForm({ initial, items, costs, names, references, label, submit, onDone }: QuoteFormProps) {
  const { data: rates } = useQuery({ queryKey: ['reference', 'rates'], queryFn: getRates, staleTime: 10 * 60_000 })
  const yuan = Number(rates?.find(({ quote_currency }) => quote_currency === 'CNY')?.rate) || null

  const { data: rule, error, refetch } = useQuery({ queryKey: ['/admin/quotes/service-fee'], queryFn: () => get<FeeRule>('/admin/quotes/service-fee') })
  const minimum = toCents(useQuery(orderMinimumQuery).data?.amount ?? '0')
  const estimate = shownTotal(references)

  // Sans la règle, les totaux affichés seraient faux.
  if (!rule) return <PageState error={error} onRetry={refetch} back={{ to: '/admin/devis', label: 'Devis' }} />
  const ruleText = describeRule(rule)

  return (
    <RecordForm
      label={label}
      initial={initial}
      rows={{ items }}
      lists={[
        {
          name: 'items',
          title: 'Articles',
          help: 'Les prix du catalogue sont déjà remplis : vérifiez-les. Videz le prix d’un article pour ne pas le proposer.',
          skipWithout: 'unit_price',
          heading: (row) => {
            const cost = costs[row.supplier_quote_id ?? '']
            return (
              <>
                {names[row.inquiry_item_id ?? '']}
                <PriceReference price={row.unit_price} reference={references[row.inquiry_item_id ?? '']} />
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
        { name: 'service_fee', label: 'Frais de service (USD)', type: 'amount', ...(ruleText && { hint: `Vide : calculés automatiquement (${ruleText}).` }) },
        { name: 'other_fees', label: 'Autres frais (USD)', type: 'amount' },
        { name: 'fee_reason', label: 'Motif si vous réduisez un prix ou les frais, ou sous le minimum', wide: true, hint: 'Vu par l’équipe seulement. Un super administrateur devra envoyer le devis.' },
        { name: 'shipping_estimate', label: 'Transport estimé (USD)', type: 'amount', hint: 'Indicatif, jamais dans le total.' },
        { name: 'estimated_delay_days', label: 'Délai estimé (jours)', type: 'integer' },
        { name: 'valid_until', label: 'Valable jusqu’au', type: 'date', hint: 'Vide : durée fixée dans les réglages.' },
        { name: 'payment_terms', label: 'Modalités de paiement', type: 'textarea' },
        { name: 'terms', label: 'Conditions', type: 'textarea' },
      ]}
      summary={(values, rows) => {
        const { merchandise, fee, expected, total, cost } = quoteTotals(values, rows.items ?? [], costs, yuan, rule)
        return (
          <div className="rounded bg-soft-gray p-gutter-lg">
            <Facts
              rows={[
                ['Estimation vue par le client', estimate !== null && formatUsd(estimate)],
                ['Marchandise', merchandise > 0 && merchandise < minimum ? <strong key="minimum" className="text-error">{formatUsd(merchandise)}, minimum {formatUsd(minimum)}</strong> : formatUsd(merchandise)],
                ['Frais de service', fee < expected ? <strong key="fee" className="text-error">{formatUsd(fee)} au lieu de {formatUsd(expected)}</strong> : formatUsd(fee)],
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
