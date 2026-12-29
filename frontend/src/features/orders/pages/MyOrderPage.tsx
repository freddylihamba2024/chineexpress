import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { LoadError } from '@/components/shared/Notice'
import { PageState } from '@/components/shared/PageState'
import { PdfButton } from '@/components/shared/PdfButton'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { orderStatus } from '@/constants/orderStatus'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDate } from '@/utils/date'
import { formatUsd, toCents } from '@/utils/money'
import { cancelOrder, getOrder, listShipments } from '../api/orders'
import { OrderAmounts } from '../components/OrderAmounts'
import { OrderProgress } from '../components/OrderProgress'
import { ShipmentCard } from '../components/ShipmentCard'
import { orderSteps } from '../steps'

function Shipments({ orderId }: { orderId: number }) {
  const { data, error, refetch } = useQuery({ queryKey: ['me', 'order', orderId, 'shipments'], queryFn: () => listShipments(orderId) })

  if (error) return <LoadError error={error} onRetry={refetch} />
  if (!data?.length) return null

  return (
    <section className="flex flex-col gap-gutter-lg">
      <h2 className="font-headline text-headline-sm text-primary-navy">{data.length > 1 ? 'Expéditions' : 'Expédition'}</h2>
      {data.map((shipment) => <ShipmentCard key={shipment.id} shipment={shipment} />)}
    </section>
  )
}

export function MyOrderPage() {
  const id = Number(useParams().id)
  const { data: order, error, refetch } = useQuery({ queryKey: ['me', 'order', id], queryFn: () => getOrder(id) })
  usePageMeta({ title: order ? `Commande ${order.order_number}` : 'Commande', noindex: true })

  if (!order) return <PageState error={error} onRetry={refetch} back={{ to: '/compte/commandes', label: 'Mes commandes' }} />

  const status = orderStatus[order.status]
  const address = order.delivery_address

  return (
    <div className="flex flex-col gap-gutter-xl">
      <div>
        <Link to="/compte/commandes" className="text-express-orange-text hover:underline">Mes commandes</Link>
        <div className="mt-gutter-sm flex flex-wrap items-center gap-gutter-md">
          <h1 className="font-headline text-headline-md text-primary-navy">{order.order_number}</h1>
          <Badge tone={status.tone}>{status.label}</Badge>
        </div>
        <p className="mt-gutter-xs text-light-on-surface-variant">
          Créée le {formatDate(order.created_at)}.{' '}
          {order.quote_id && <Link to={`/compte/devis/${order.quote_id}`} className="underline">Devis {order.quote_number}</Link>}
        </p>
      </div>

      <div className="grid items-start gap-gutter-xl xl:grid-cols-[1fr_380px]">
        <div className="flex min-w-0 flex-col gap-gutter-xl xl:order-last">
          <OrderAmounts order={order} />
          {order.status !== 'cancelled' && <PdfButton url={`/me/orders/${id}/pdf`} name={`facture-${order.order_number}`}>Télécharger la facture en PDF</PdfButton>}
        </div>
        <div className="flex min-w-0 flex-col gap-gutter-xl">
          {order.status !== 'cancelled' && <OrderProgress steps={orderSteps(order)} />}
          <Shipments orderId={id} />
          <Card className="p-gutter-xl">
            <h2 className="font-headline text-headline-sm text-primary-navy">Articles</h2>
            <ul className="divide-y divide-border-subtle">
              {order.items.map((item) => (
                <li key={item.id} className="flex gap-gutter-lg py-gutter-lg">
                  <div className="w-16 shrink-0"><ProductImage url={item.image_url} alt="" className="rounded" /></div>
                  <span className="min-w-0 flex-1 break-words">
                    <span className="block font-title text-title-md">{item.product_name}</span>
                    <span className="text-light-on-surface-variant tabular-nums">{item.quantity} × {formatUsd(toCents(item.unit_price))}</span>
                  </span>
                  <span className="shrink-0 font-title text-title-md tabular-nums">{formatUsd(toCents(item.line_total))}</span>
                </li>
              ))}
            </ul>
            {order.customer_note && <p className="border-t border-border-subtle pt-gutter-lg break-words whitespace-pre-line">{order.customer_note}</p>}
          </Card>
          {address && (
            <Card className="p-gutter-xl break-words">
              <h2 className="font-headline text-headline-sm text-primary-navy">Livraison</h2>
              <p className="mt-gutter-md font-semibold">{address.recipient_name}, {address.recipient_phone}</p>
              <p>{[address.address_line1, address.address_line2, address.landmark, address.city, address.province].filter(Boolean).join(', ')}</p>
            </Card>
          )}
          <div className="flex flex-wrap gap-gutter-md">
            <Link to={`/compte/paiements?commande=${id}`} className={buttonClass('outline', 'min-h-11')}>Voir les paiements</Link>
            <Link to={`/compte/messages/nouveau?commande=${id}`} className={buttonClass('outline', 'min-h-11')}>Écrire à l’équipe</Link>
          </div>
          {order.status === 'awaiting_payment' && order.payment_status === 'unpaid' && (
            <ConfirmAction label="Annuler ma commande" question="Annuler définitivement cette commande ?" confirm="Oui, annuler" action={() => cancelOrder(id)} />
          )}
        </div>
      </div>
    </div>
  )
}
