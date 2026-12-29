import { useQuery } from '@tanstack/react-query'
import type { Row } from '@/components/workspace/formBody'
import { toRow } from '@/components/workspace/formBody'
import { RecordForm } from '@/components/workspace/RecordForm'
import { labelOptions, transportModes } from '@/constants/statuses'
import { partnersQuery, type OrderSummary } from '@/services/staff'
import type { Shipment } from '../types'

interface ShipmentFormProps {
  /** Formulaire en cartes, sur sa propre page. */
  title?: string
  items: OrderSummary['items']
  shipment?: Shipment
  label: string
  submit: (body: Record<string, unknown>) => Promise<Shipment>
  onDone?: (shipment: Shipment) => unknown
}

export function ShipmentForm({ title, items, shipment, label, submit, onDone }: ShipmentFormProps) {
  const { data: carriers = [] } = useQuery(partnersQuery)
  // Une fois partie, la liste de colisage ne change plus.
  const packing = !shipment || shipment.status === 'preparing'
  const grouped = Boolean(shipment?.group_id)
  const rows = items.map((item): Row => {
    const line = shipment?.items.find(({ order_item_id }) => order_item_id === item.id)
    if (line) return { ...toRow(line, ['package_count', 'weight_kg', 'volume_m3', 'quantity']), order_item_id: String(item.id) }
    return { order_item_id: String(item.id), quantity: shipment ? '' : String(item.quantity), package_count: '1', weight_kg: '', volume_m3: '' }
  })

  return (
    <RecordForm
      {...(title && { title })}
      label={label}
      variant="primary"
      fields={[
        { name: 'transport_mode', label: 'Mode', type: 'select', required: true, options: labelOptions(transportModes) },
        { name: 'shipping_partner_id', label: 'Transporteur', type: 'select', options: carriers },
        { name: 'tracking_number', label: 'Numéro de suivi' },
        // Le coût d'une expédition groupée vient de la répartition du groupage.
        ...(grouped ? [] : [
          { name: 'shipping_cost', label: 'Coût payé au transporteur', type: 'amount' as const, hint: 'Invisible pour le client.' },
          { name: 'currency_code', label: 'Devise du coût', type: 'select' as const, options: [['USD', 'Dollar (USD)'], ['CNY', 'Yuan (CNY)'], ['CDF', 'Franc congolais (CDF)']] as [string, string][] },
        ]),
        { name: 'estimated_departure_at', label: 'Départ prévu', type: 'date' },
        { name: 'estimated_arrival_at', label: 'Arrivée prévue', type: 'date' },
      ]}
      lists={packing ? [
        {
          name: 'items',
          title: 'Colisage par article',
          help: 'Colis, poids et volume sont facultatifs ; indiquez le total de la ligne. Videz la quantité d’un article expédié à part.',
          skipWithout: 'quantity',
          inline: true,
          heading: (row) => <span className="font-title text-title-md text-primary-navy">{items.find(({ id }) => String(id) === row.order_item_id)?.product_name}</span>,
          fields: [
            { name: 'quantity', label: 'Quantité', type: 'integer', required: true },
            { name: 'package_count', label: 'Colis', type: 'integer', plain: true },
            { name: 'weight_kg', label: 'Poids (kg)', type: 'amount', plain: true },
            { name: 'volume_m3', label: 'Volume (m³)', type: 'amount', plain: true },
          ],
        },
      ] : []}
      initial={{
        ...(shipment ? toRow(shipment, ['transport_mode', 'shipping_partner_id', 'tracking_number', ...(grouped ? [] : ['shipping_cost'])]) : { transport_mode: 'air' }),
        ...(!grouped && { currency_code: shipment?.currency_code ?? 'USD' }),
        estimated_departure_at: shipment?.estimated_departure_at?.slice(0, 10) ?? '',
        estimated_arrival_at: shipment?.estimated_arrival_at?.slice(0, 10) ?? '',
      }}
      rows={{ items: rows }}
      // L'API demande toujours la liste, même figée.
      submit={(body) => submit(packing ? body : { ...body, items: shipment.items.map(({ order_item_id, quantity }) => ({ order_item_id, quantity })) })}
      {...(onDone && { onDone })}
    />
  )
}
