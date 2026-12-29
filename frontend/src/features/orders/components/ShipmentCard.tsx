import { FileLinks } from '@/components/shared/FileLinks'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import { formatDate, formatDateTime } from '@/utils/date'
import { formatCdf, formatUsd, toCents } from '@/utils/money'
import { deliveryStatus, shipmentStatus, transportMode } from '../shipmentStatus'
import type { Delivery, Shipment } from '../types'

function DeliveryDetails({ delivery }: { delivery: Delivery }) {
  const date = delivery.delivered_at ?? delivery.scheduled_at
  const contact = [delivery.agent_name, delivery.agent_phone].filter(Boolean).join(', ')

  return (
    <div className="rounded bg-soft-gray p-gutter-md">
      <p className="font-title text-title-md">{deliveryStatus[delivery.status]}{date && `, ${formatDateTime(date)}`}</p>
      {contact && <p>Livreur : {contact}</p>}
      {delivery.confirmed_by_name && <p>Reçue par {delivery.confirmed_by_name}</p>}
      {delivery.delivery_fee !== null && toCents(delivery.delivery_fee) > 0 && (
        <p>Frais de livraison : {delivery.currency_code === 'CDF' ? formatCdf(toCents(delivery.delivery_fee), 1) : formatUsd(toCents(delivery.delivery_fee))}</p>
      )}
    </div>
  )
}

export function ShipmentCard({ shipment }: { shipment: Shipment }) {
  const status = shipmentStatus[shipment.status]
  const facts = [
    ['Transport', transportMode[shipment.transport_mode] ?? shipment.transport_mode],
    ['Transporteur', shipment.carrier],
    ['Numéro de suivi', shipment.tracking_number],
    ['Colis', shipment.package_count > 0 ? String(shipment.package_count) : null],
    ['Poids', shipment.weight_kg && `${Number(shipment.weight_kg).toLocaleString('fr-FR')} kg`],
    ['Volume', shipment.volume_m3 && `${Number(shipment.volume_m3).toLocaleString('fr-FR')} m³`],
    shipment.arrived_at
      ? ['Arrivée', formatDate(shipment.arrived_at)]
      : ['Arrivée prévue', shipment.estimated_arrival_at && formatDate(shipment.estimated_arrival_at)],
  ].filter((fact): fact is [string, string] => Boolean(fact[1]))
  const events = [...shipment.events].sort((a, b) => b.event_at.localeCompare(a.event_at) || b.id - a.id)

  return (
    <Card className="flex flex-col gap-gutter-lg p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
        <h3 className="font-title text-title-lg text-primary-navy">{shipment.shipment_number}</h3>
        <Badge tone={status.tone}>{status.label}</Badge>
      </div>
      <p className="break-words">{shipment.items.map(({ product_name, quantity }) => `${quantity} × ${product_name}`).join(', ')}</p>
      <dl className="grid grid-cols-2 gap-gutter-md sm:grid-cols-3">
        {facts.map(([label, value]) => (
          <div key={label} className="min-w-0">
            <dt className="font-label text-label-md text-light-on-surface-variant">{label}</dt>
            <dd className="break-words">{value}</dd>
          </div>
        ))}
      </dl>
      {shipment.deliveries.map((delivery) => <DeliveryDetails key={delivery.id} delivery={delivery} />)}
      {events.length > 0 && (
        <ol className="flex flex-col gap-gutter-md border-t border-border-subtle pt-gutter-lg">
          {events.map((event) => (
            <li key={event.id}>
              <p className="font-title text-title-md">{shipmentStatus[event.status].label}{event.location && `, ${event.location}`}</p>
              {event.description && <p className="break-words">{event.description}</p>}
              <p className="text-body-sm text-light-on-surface-variant">{formatDateTime(event.event_at)}</p>
            </li>
          ))}
        </ol>
      )}
      <FileLinks files={shipment.files} />
    </Card>
  )
}
