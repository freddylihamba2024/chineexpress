import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { labelOf, labelOptions, shipmentStatuses, statusOptions, transportModes } from '@/constants/statuses'
import { formatDate } from '@/utils/date'
import { measures } from '../measures'
import type { ShipmentRow } from '../types'

export function ShipmentsPage() {
  return (
    <ListPage<ShipmentRow>
      title="Expéditions"
      help="Une expédition se crée depuis une commande."
      url="/admin/shipments"
      search="Expédition, commande, client ou suivi"
      filters={[
        { param: 'statut', api: 'status', label: 'Étape', options: statusOptions(shipmentStatuses) },
        { param: 'transport', api: 'transport_mode', label: 'Transport', options: labelOptions(transportModes) },
      ]}
      scopes={{ commande: 'order_id' }}
      empty="Aucune expédition"
      row={(shipment) => (
        <RowCard
          key={shipment.id}
          to={`/admin/expeditions/${shipment.id}`}
          title={`${shipment.shipment_number} · ${shipment.customer_name}`}
          lines={[shipment.order_number, labelOf(transportModes, shipment.transport_mode), shipment.carrier, measures(shipment), shipment.estimated_arrival_at && `Arrivée prévue le ${formatDate(shipment.estimated_arrival_at)}`]}
          badges={<StatusBadge of={shipmentStatuses} value={shipment.status} />}
        />
      )}
    />
  )
}
