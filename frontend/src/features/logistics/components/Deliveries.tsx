import { FileLinks } from '@/components/shared/FileLinks'
import { Action } from '@/components/workspace/Action'
import { AddressText, Panel, StatusBadge } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { deliveryStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, postForm, put } from '@/services/request'
import { formatDate, formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { Delivery, Shipment } from '../types'

const day: Field = { name: 'scheduled_at', label: 'Date prévue', type: 'date' }
const notes: Field = { name: 'notes', label: 'Notes internes', type: 'textarea' }

function DeliveryActions({ delivery: { id, status, scheduled_at } }: { delivery: Delivery }) {
  const set = (next: string) => (body: object) => put(`/admin/deliveries/${id}/status`, { ...body, status: next })
  const waiting = status === 'pending' || status === 'scheduled' || status === 'failed'

  return (
    <div className="flex flex-wrap gap-gutter-sm">
      {waiting && (
        <>
          <Action open="Partie en livraison" openVariant="primary" question="Le livreur a pris la marchandise ?" label="Confirmer" submit={set('out_for_delivery')} />
          <Action open={status === 'pending' ? 'Fixer la date' : 'Changer la date'} question="Le client est prévenu." label="Enregistrer" fields={[{ ...day, required: true }, notes]} initial={{ scheduled_at: scheduled_at?.slice(0, 10) ?? '' }} submit={set('scheduled')} />
        </>
      )}
      {status === 'out_for_delivery' && (
        <>
          <Action
            open="Confirmer la remise"
            openVariant="primary"
            label="Confirmer la remise"
            fields={[
              { name: 'confirmed_by_name', label: 'Reçu par', required: true },
              { name: 'confirmation_type', label: 'Preuve', type: 'select', required: true, options: [['signature', 'Signature'], ['photo', 'Photo'], ['staff_confirmation', 'Constat du livreur'], ['other', 'Autre']] },
              { name: 'file', label: 'Signature ou photo', type: 'file' },
              { name: 'notes', label: 'Notes', type: 'textarea' },
            ]}
            submit={(body, file) => postForm(`/admin/deliveries/${id}/confirm`, body as Record<string, string>, file)}
          />
          <Action open="Livraison échouée" openVariant="danger" question="L’expédition passe en incident." label="Confirmer l’échec" variant="danger" fields={[notes]} submit={set('failed')} />
        </>
      )}
      {(waiting || status === 'out_for_delivery') && <Action open="Marchandise retournée" question="La livraison est close et l’expédition passe en incident." label="Confirmer" fields={[notes]} submit={set('returned')} />}
    </div>
  )
}

export function Deliveries({ shipment }: { shipment: Shipment }) {
  const canEdit = useCan()('shipments.update')
  const final = shipment.status === 'delivered' || shipment.status === 'cancelled'
  const active = shipment.deliveries.some(({ status }) => status !== 'returned')
  if (shipment.deliveries.length === 0 && (final || !canEdit)) return null

  return (
    <Panel title="Livraison au client" help="La remise demande le transport payé, sauf réglage contraire.">
      <ul className="divide-y divide-border-subtle">
        {shipment.deliveries.map((delivery) => (
          <li key={delivery.id} className="flex flex-col gap-gutter-sm py-gutter-md">
            <div className="flex flex-wrap items-start justify-between gap-gutter-sm">
              <AddressText address={delivery.address} />
              <StatusBadge of={deliveryStatuses} value={delivery.status} />
            </div>
            <p className="text-light-on-surface-variant">
              {[
                delivery.scheduled_at && `Prévue le ${formatDate(delivery.scheduled_at)}`,
                delivery.agent_name,
                delivery.agent_phone,
                delivery.delivery_fee && `Frais : ${formatMoney(delivery.delivery_fee, delivery.currency_code)}`,
                delivery.delivered_at && `Remise à ${delivery.confirmed_by_name} le ${formatDateTime(delivery.delivered_at)}`,
              ].filter(Boolean).join(' · ')}
            </p>
            {delivery.notes && <p className="whitespace-pre-line">{delivery.notes}</p>}
            {delivery.confirmation_notes && <p className="whitespace-pre-line">{delivery.confirmation_notes}</p>}
            <FileLinks files={delivery.files} />
            {canEdit && !final && <DeliveryActions delivery={delivery} />}
          </li>
        ))}
      </ul>
      {canEdit && !final && !active && (
        <Action
          open="Planifier la livraison"
          openVariant="secondary"
          question="À l’adresse de la commande. Avec une date, le client est prévenu."
          label="Planifier"
          fields={[day, { name: 'agent_name', label: 'Livreur' }, { name: 'agent_phone', label: 'Téléphone du livreur', type: 'tel' }, { name: 'delivery_fee', label: 'Frais de livraison (USD)', type: 'amount' }, notes]}
          submit={(body) => post(`/admin/shipments/${shipment.id}/deliveries`, body)}
        />
      )}
    </Panel>
  )
}
