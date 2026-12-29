import { Link } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { dueCents, payUrl } from '@/constants/orderStatus'
import type { OrderRow } from '@/types/order'
import { formatUsd, toCents } from '@/utils/money'

const usd = (amount: string) => formatUsd(toCents(amount))

function Rows({ rows }: { rows: [string, string][] }) {
  return (
    <dl className="flex flex-col gap-gutter-sm tabular-nums">
      {rows.map(([label, value]) => (
        <div key={label} className="flex justify-between gap-gutter-lg"><dt>{label}</dt><dd>{value}</dd></div>
      ))}
    </dl>
  )
}

function Due({ cents }: { cents: number }) {
  return (
    <p className="flex justify-between gap-gutter-lg border-t border-border-subtle pt-gutter-md font-title text-title-lg text-primary-navy tabular-nums">
      <span>Reste à payer</span>
      <span>{formatUsd(cents)}</span>
    </p>
  )
}

/** Règle métier : la marchandise et le transport se paient à part et ne sont jamais additionnés. */
export function OrderAmounts({ order }: { order: OrderRow }) {
  const due = dueCents(order, 'merchandise')
  // Confirmée sans être entièrement payée : l'acompte a été accepté.
  const balance = due > 0 && order.payment_status === 'partially_paid' && order.confirmed_at !== null
  const shippingDue = dueCents(order, 'shipping')

  return (
    <>
      <Card className="flex flex-col gap-gutter-md p-gutter-xl">
        <h2 className="font-headline text-headline-sm text-primary-navy">Marchandise et frais</h2>
        <Rows
          rows={[
            ['Marchandise', usd(order.merchandise_subtotal)],
            ['Frais de service', usd(order.service_fee)],
            ...(toCents(order.other_fees) > 0 ? [['Autres frais', usd(order.other_fees)] as [string, string]] : []),
            ['Total', usd(order.total_amount)],
            ...(order.deposit ? [[`Acompte minimum (${order.deposit.percent} %)`, usd(order.deposit.amount)] as [string, string]] : []),
            ['Déjà payé', usd(order.amount_paid)],
          ]}
        />
        <Due cents={due} />
        {balance && <p className="rounded-md bg-gold-container p-gutter-md text-on-gold-container">Acompte reçu. Le solde se paie avant l’expédition.</p>}
        {due > 0 && <Link to={payUrl(order.id, 'merchandise')} className={buttonClass('primary', 'min-h-12')}>{balance ? 'Payer le solde' : 'Payer'}</Link>}
      </Card>
      <Card className="flex flex-col gap-gutter-md p-gutter-xl">
        <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
          <h2 className="font-headline text-headline-sm text-primary-navy">Transport international</h2>
          {order.shipping_amount === null && order.status !== 'cancelled' && <Badge>En attente de pesée</Badge>}
        </div>
        {order.shipping_amount === null ? (
          <p className="text-light-on-surface-variant">Payé séparément. Montant fixé après la pesée ou la mesure de la marchandise.</p>
        ) : (
          <>
            <Rows rows={[['Montant', usd(order.shipping_amount)], ['Déjà payé', usd(order.shipping_paid)]]} />
            <Due cents={shippingDue} />
            {shippingDue > 0 && <Link to={payUrl(order.id, 'shipping')} className={buttonClass('primary', 'min-h-12')}>Payer le transport</Link>}
          </>
        )}
      </Card>
    </>
  )
}
