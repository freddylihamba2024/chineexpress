import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { FileLinks } from '@/components/shared/FileLinks'
import { PageState } from '@/components/shared/PageState'
import { Action } from '@/components/workspace/Action'
import { Columns, Facts, PageHead, Panel, StatusBadge, Timeline } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { labelOf, shipmentStatuses, statusOptions, transportModes } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, postForm, put } from '@/services/request'
import { orderQuery } from '@/services/staff'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { Deliveries } from '../components/Deliveries'
import { ShipmentForm } from '../components/ShipmentForm'
import { measures } from '../measures'
import type { Shipment } from '../types'

const back = { to: '/admin/expeditions', label: 'Expéditions' }

function Edit({ shipment }: { shipment: Shipment }) {
  const { data: order, error, refetch } = useQuery(orderQuery(shipment.order_id))
  if (!order) return <PageState error={error} onRetry={refetch} back={back} />

  return <ShipmentForm items={order.items} shipment={shipment} label="Enregistrer" submit={(body) => put<Shipment>(`/admin/shipments/${shipment.id}`, body)} />
}

function Track({ shipment }: { shipment: Shipment }) {
  const can = useCan()
  const steps = ['picked_up', 'in_transit', 'customs', 'arrived', 'out_for_delivery', 'exception', ...(can('shipments.validate') ? ['delivered', 'cancelled'] : [])]

  return (
    <RecordForm
      label="Ajouter au suivi"
      fields={[
        { name: 'status', label: 'Étape', type: 'select', required: true, wide: true, options: statusOptions(shipmentStatuses, steps) },
        { name: 'location', label: 'Lieu' },
        { name: 'event_at', label: 'Date', type: 'date', hint: 'Vide : maintenant.' },
        { name: 'description', label: 'Message visible par le client', type: 'textarea' },
      ]}
      submit={(body) => post(`/admin/shipments/${shipment.id}/events`, body)}
    />
  )
}

export function ShipmentPage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<Shipment> url={`/admin/shipments/${id}`} title={({ shipment_number }) => shipment_number} back={back}>
      {(shipment) => {
        const open = shipment.status !== 'delivered' && shipment.status !== 'cancelled'
        const canEdit = open && can('shipments.update')
        return (
          <>
            <PageHead
              title={shipment.shipment_number}
              back={back}
              badge={<StatusBadge of={shipmentStatuses} value={shipment.status} />}
              meta={
                <>
                  {shipment.customer_name} · {can('orders.view') ? <Link to={`/admin/commandes/${shipment.order_id}`} className="underline">Commande {shipment.order_number}</Link> : shipment.order_number}
                  {shipment.group_id && <> · <Link to={`/admin/groupages/${shipment.group_id}`} className="underline">Voir le groupage</Link></>}
                </>
              }
            />
            <Columns
              aside={
                <>
                  {canEdit && <Panel title="Suivi" help="Le client voit chaque étape."><Track shipment={shipment} /></Panel>}
                  <Panel title="Transport">
                    <Facts
                      rows={[
                        ['Mode', labelOf(transportModes, shipment.transport_mode)],
                        ['Transporteur', shipment.carrier],
                        ['Numéro de suivi', shipment.tracking_number],
                        ['Mesures', measures(shipment)],
                        ['Coût transporteur', shipment.shipping_cost && formatMoney(shipment.shipping_cost, shipment.currency_code)],
                        ['Départ prévu', shipment.estimated_departure_at && formatDate(shipment.estimated_departure_at)],
                        ['Départ', shipment.departed_at && formatDate(shipment.departed_at)],
                        ['Arrivée prévue', shipment.estimated_arrival_at && formatDate(shipment.estimated_arrival_at)],
                        ['Arrivée', shipment.arrived_at && formatDate(shipment.arrived_at)],
                      ]}
                    />
                  </Panel>
                </>
              }
            >
              <Panel title="Contenu">
                <ul className="divide-y divide-border-subtle">
                  {shipment.items.map((item) => (
                    <li key={item.id} className="flex flex-wrap items-center justify-between gap-gutter-md py-gutter-md">
                      <div className="min-w-0">
                        <p className="font-title text-title-md break-words text-primary-navy">{item.product_name}</p>
                        <p className="text-body-sm text-light-on-surface-variant tabular-nums">{item.quantity} pièce{item.quantity > 1 && 's'} · {item.package_count} colis</p>
                      </div>
                      <p className="tabular-nums">{measures({ weight_kg: item.weight_kg, volume_m3: item.volume_m3 })}</p>
                    </li>
                  ))}
                </ul>
              </Panel>
              <Deliveries shipment={shipment} />
              {canEdit && can('orders.view') && <Panel title="Modifier l’expédition"><Edit shipment={shipment} /></Panel>}
              <Panel
                title="Fichiers"
                action={can('shipments.update') && (
                  <Action
                    open="Joindre un fichier"
                    label="Envoyer"
                    fields={[{ name: 'file', label: 'Choisir un fichier', type: 'file', required: true, wide: true }, { name: 'visible_to_customer', label: 'Visible par le client', type: 'checkbox', wide: true }]}
                    submit={(body, file) => postForm(`/admin/shipments/${shipment.id}/files`, { visible_to_customer: String(body.visible_to_customer) }, file)}
                  />
                )}
              >
                {shipment.files.length === 0 ? <p className="text-light-on-surface-variant">Aucun fichier pour le moment.</p> : <FileLinks files={shipment.files} />}
              </Panel>
              {shipment.events.length > 0 && <Panel title="Historique"><Timeline entries={shipment.events.map(({ status, location, description, event_at }) => ({ title: shipmentStatuses[status]?.label ?? status, date: event_at, by: location, text: description }))} /></Panel>}
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
