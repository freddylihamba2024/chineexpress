import { useQuery } from '@tanstack/react-query'
import { LoadError } from '@/components/shared/Notice'
import { Badge } from '@/components/ui/Badge'
import { Action } from '@/components/workspace/Action'
import { Facts, Panel } from '@/components/workspace/parts'
import type { Option } from '@/constants/statuses'
import { get, post, remove } from '@/services/request'
import { formatMoney, toCents } from '@/utils/money'
import type { OrderProfit } from '../types/staff'

const categories: Option[] = [
  ['payment_fee', 'Frais de paiement'], ['partner_commission', 'Commission du partenaire'], ['local_delivery', 'Livraison locale'],
  ['transport', 'Transport international'], ['customs', 'Douane et taxes'], ['loss', 'Perte ou casse'], ['other', 'Autre'],
]
const names = new Map(categories)
const usd = (amount: string | null) => (amount === null ? 'Inconnu' : formatMoney(amount, 'USD'))

/** Gain réel, réservé à la permission profits.view. */
export function ProfitPanel({ orderId }: { orderId: number }) {
  const url = `/admin/orders/${orderId}`
  const { data, error, refetch } = useQuery({ queryKey: [`${url}/profit`], queryFn: () => get<OrderProfit>(`${url}/profit`) })

  if (!data) return <Panel title="Gain réel">{error ? <LoadError error={error} onRetry={refetch} /> : <p role="status">Chargement…</p>}</Panel>

  return (
    <Panel title="Gain réel" help="En USD. Réservé à la direction." confidential action={<Badge tone={data.is_final ? 'success' : 'warning'}>{data.is_final ? 'Définitif' : 'Provisoire'}</Badge>}>
      <Facts
        rows={[
          ['Reçu du client', usd(data.received)],
          ['Achat en Chine', usd(data.supplier_cost)],
          ['Transporteur', usd(data.shipping_cost)],
          ['Autres coûts', usd(data.other_costs)],
          ['Gain', <strong key="gain" className={data.profit !== null && toCents(data.profit) < 0 ? 'text-error' : undefined}>{usd(data.profit)}</strong>, 'total'],
        ]}
      />
      {data.missing.length > 0 && (
        <div className="mt-gutter-md rounded-md bg-gold-container p-gutter-md text-on-gold-container">
          <p className="font-semibold">Ce gain peut encore changer</p>
          <ul className="mt-gutter-xs list-disc pl-gutter-lg">{data.missing.map((reason) => <li key={reason}>{reason}</li>)}</ul>
        </div>
      )}
      {data.costs.length > 0 && (
        <ul className="mt-gutter-md divide-y divide-border-subtle border-t border-border-subtle">
          {data.costs.map(({ id, category, amount, note, created_by }) => (
            <li key={id} className="flex flex-wrap items-center justify-between gap-x-gutter-md gap-y-gutter-xs py-gutter-sm">
              <div className="min-w-0 flex-1">
                <p className="break-words">{names.get(category) ?? category} : <span className="font-semibold tabular-nums">{usd(amount)}</span></p>
                <p className="text-body-sm break-words text-light-on-surface-variant">{[note, created_by].filter(Boolean).join(' · ')}</p>
              </div>
              <Action open="Retirer" question={`${names.get(category) ?? category}, ${usd(amount)} : ce coût ne sera plus compté.`} label="Oui, retirer" variant="danger" submit={() => remove(`${url}/costs/${id}`)} />
            </li>
          ))}
        </ul>
      )}
      <div className="mt-gutter-md flex flex-col">
        <Action
          open="Ajouter un coût"
          question="L’achat et le transporteur sont déjà comptés. Sans autre coût, saisissez 0."
          label="Ajouter"
          fields={[
            { name: 'category', label: 'Type', type: 'select', required: true, wide: true, options: categories },
            { name: 'amount', label: 'Montant (USD)', type: 'amount', required: true, wide: true },
            { name: 'note', label: 'Note', wide: true },
          ]}
          submit={(body) => post(`${url}/costs`, body)}
        />
      </div>
    </Panel>
  )
}
