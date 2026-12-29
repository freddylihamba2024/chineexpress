import { Link } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { dueCents, orderStatus, payUrl } from '@/constants/orderStatus'
import type { OrderRow } from '@/types/order'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/date'
import { formatUsd, toCents } from '@/utils/money'

function Figure({ label, value, due = false }: { label: string; value: string; due?: boolean }) {
  return (
    <div className="flex flex-col justify-between">
      <dt className="text-body-sm text-light-on-surface-variant">{label}</dt>
      <dd className={cn('font-title text-title-md', due ? 'text-express-orange-text' : 'text-primary-navy')}>{value}</dd>
    </div>
  )
}

export function OrderList({ orders }: { orders: OrderRow[] }) {
  return (
    <ul className="flex flex-col gap-gutter-md sm:gap-gutter-lg">
      {orders.map((order) => {
        const due = dueCents(order, 'merchandise')
        const shippingDue = dueCents(order, 'shipping')
        const status = orderStatus[order.status]
        const unweighed = order.shipping_amount === null && order.status !== 'cancelled'

        return (
          <li key={order.id} className="relative rounded-md border border-border-subtle bg-pure-white p-gutter-lg hover:border-express-orange sm:p-gutter-xl">
            <div className="flex flex-wrap items-center justify-between gap-gutter-sm border-b border-border-subtle pb-gutter-md">
              <div className="min-w-0">
                <Link to={`/compte/commandes/${order.id}`} className="font-title text-title-lg text-primary-navy tabular-nums after:absolute after:inset-0">
                  {order.order_number}
                </Link>
                <p className="text-body-sm break-words text-light-on-surface-variant">
                  {order.first_item}
                  {order.item_count > 1 && ` et ${order.item_count - 1} autre${order.item_count > 2 ? 's' : ''}`}
                  {' · '}
                  {formatDate(order.created_at)}
                </p>
              </div>
              <Badge tone={status.tone}>{status.label}</Badge>
            </div>
            <div className="mt-gutter-md flex flex-col gap-gutter-md sm:flex-row sm:items-center">
              {/* Le transport reste une colonne à part, jamais ajoutée au total. */}
              <dl className="grid grow grid-cols-[repeat(auto-fit,minmax(6rem,1fr))] gap-gutter-md tabular-nums">
                <Figure label="Total hors transport" value={formatUsd(toCents(order.total_amount))} />
                <Figure label="Reste à payer" value={formatUsd(due)} due={due > 0} />
                <Figure label="Transport à payer" value={unweighed ? 'Après pesée' : formatUsd(shippingDue)} due={shippingDue > 0} />
              </dl>
              {/* Au-dessus du lien qui couvre la carte. */}
              {due + shippingDue > 0 ? (
                <Link to={payUrl(order.id, due > 0 ? 'merchandise' : 'shipping')} className={buttonClass('primary', 'relative min-h-11 sm:w-32')}>Payer</Link>
              ) : (
                <Link to={`/compte/commandes/${order.id}`} className={buttonClass('outline', 'relative min-h-11 sm:w-32')}>
                  {order.status === 'cancelled' ? 'Voir le détail' : 'Voir le suivi'}
                </Link>
              )}
            </div>
          </li>
        )
      })}
    </ul>
  )
}
