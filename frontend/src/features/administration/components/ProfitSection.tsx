import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError } from '@/components/shared/Notice'
import { Badge } from '@/components/ui/Badge'
import { Facts, Panel } from '@/components/workspace/parts'
import { get } from '@/services/request'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/date'
import { formatMoney, toCents } from '@/utils/money'
import type { ProfitReport } from '../types'

const usd = (amount: string | null) => (amount === null ? 'Inconnu' : formatMoney(amount, 'USD'))
const isLoss = (amount: string | null) => amount !== null && toCents(amount) < 0

/** Gain des commandes closes sur la période du rapport, réservé à la permission profits.view. */
export function ProfitSection({ query }: { query: { from: string | undefined; to: string | undefined } }) {
  const { data, error, refetch } = useQuery({ queryKey: ['/admin/reports/profits', query], queryFn: () => get<ProfitReport>('/admin/reports/profits', query), placeholderData: keepPreviousData })

  return (
    <Panel title="Gain réel par commande" help="Commandes terminées ou annulées sur la période. Réservé à la direction." confidential>
      {error ? <LoadError error={error} onRetry={refetch} /> : !data ? <p role="status">Chargement…</p> : data.rows.length === 0 ? <p>Aucune commande close sur cette période.</p> : (
        <>
          <Facts
            rows={[
              ['Gain moyen par commande', <strong key="moyen" className={cn('text-title-lg', isLoss(data.average) ? 'text-error' : 'text-primary-navy')}>{usd(data.average)}</strong>],
              ['Reçu des clients', usd(data.received)],
              ['Coûts', usd(data.total_costs)],
              ['Gain total', usd(data.profit), 'total'],
            ]}
          />
          {data.incomplete > 0 && <p className="mt-gutter-md rounded-md bg-gold-container p-gutter-md text-on-gold-container">{data.incomplete > 1 ? `${data.incomplete} commandes ont` : '1 commande a'} un gain provisoire : ouvrez-les pour voir ce qui manque.</p>}
          <ul className="mt-gutter-md divide-y divide-border-subtle border-t border-border-subtle">
            {data.rows.map((row) => (
              <li key={row.order_id} className="flex flex-wrap items-center justify-between gap-x-gutter-lg gap-y-gutter-xs py-gutter-md">
                <div className="min-w-0 flex-1 basis-52">
                  <Link to={`/admin/commandes/${row.order_id}`} className="inline-flex min-h-11 items-center font-semibold text-primary-navy hover:underline">{row.order_number}</Link>
                  <p className="text-body-sm break-words text-light-on-surface-variant">{row.customer_name} · {formatDate(row.closed_at)} · reçu {usd(row.received)}, coûts {row.total_costs === null ? 'inconnus' : usd(row.total_costs)}</p>
                </div>
                {row.status === 'cancelled' && <Badge tone="muted">Annulée</Badge>}
                {!row.is_final && <Badge tone="warning">Provisoire</Badge>}
                <span className={cn('font-title text-title-md whitespace-nowrap tabular-nums', isLoss(row.profit) ? 'text-error' : 'text-primary-navy')}>{usd(row.profit)}</span>
              </li>
            ))}
          </ul>
        </>
      )}
    </Panel>
  )
}
