import { useQuery } from '@tanstack/react-query'
import { useNavigate, useSearchParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { PageHead } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { post } from '@/services/request'
import { orderQuery } from '@/services/staff'
import { ShipmentForm } from '../components/ShipmentForm'
import type { Shipment } from '../types'

export function NewShipmentPage() {
  usePageMeta({ title: 'Créer une expédition', noindex: true })
  const id = Number(useSearchParams()[0].get('commande')) || 0
  const navigate = useNavigate()
  const { data: order, error, refetch } = useQuery(orderQuery(id))
  const back = { to: id ? `/admin/commandes/${id}` : '/admin/commandes', label: 'Retour à la commande' }

  if (!order) return <PageState error={error} onRetry={refetch} back={back} />

  return (
    <>
      <PageHead title="Créer une expédition" back={back} meta={`${order.order_number} · ${order.customer_name}`} />
      <div className="max-w-4xl">
        <ShipmentForm title="Transport" items={order.items} label="Créer l’expédition" submit={(body) => post<Shipment>(`/admin/orders/${id}/shipments`, body)} onDone={(shipment) => navigate(`/admin/expeditions/${shipment.id}`)} />
      </div>
    </>
  )
}
