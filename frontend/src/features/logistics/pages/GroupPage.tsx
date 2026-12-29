import { useQuery } from '@tanstack/react-query'
import { useParams } from 'react-router'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { Action } from '@/components/workspace/Action'
import { toRow } from '@/components/workspace/formBody'
import { Columns, Facts, PageHead, Panel, RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { groupStatuses, labelOf, transportModes, type Option } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { getPage, post, put, remove } from '@/services/request'
import { partnersQuery } from '@/services/staff'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { groupFields } from '../groupFields'
import { measures } from '../measures'
import type { Group, ShipmentRow } from '../types'

const back = { to: '/admin/groupages', label: 'Groupages' }

export function GroupPage() {
  const { id } = useParams()
  const can = useCan()
  const { data: carriers = [] } = useQuery(partnersQuery)
  const url = `/admin/shipment-groups/${id}`

  return (
    <RecordView<Group> url={url} title={({ group_number }) => group_number} back={back}>
      {(group) => {
        const open = group.status === 'open'
        const canEdit = can('shipments.update')
        const searchShipments = async (search: string) =>
          (await getPage<ShipmentRow>('/admin/shipments', { status: 'preparing', transport_mode: group.transport_mode, search, per_page: 50 })).rows
            .filter((shipment) => !group.shipments.some(({ shipment_id }) => shipment_id === shipment.id))
            .map((shipment): Option => [String(shipment.id), `${shipment.shipment_number} · ${shipment.customer_name} (${measures(shipment)})`])
        const location = { name: 'location', label: 'Lieu', wide: true }

        return (
          <>
            <PageHead title={group.group_number} back={back} badge={<StatusBadge of={groupStatuses} value={group.status} />} meta={[labelOf(transportModes, group.transport_mode), group.carrier].filter(Boolean).join(' · ')} />
            <Columns
              summary={
                <Panel title="Résumé">
                  <Facts
                    rows={[
                      ['Expéditions', group.shipment_count],
                      ['Poids total', group.weight_kg && measures({ weight_kg: group.weight_kg, volume_m3: null })],
                      ['Volume total', group.volume_m3 && measures({ weight_kg: null, volume_m3: group.volume_m3 })],
                      ['Date limite', group.closes_at && formatDate(group.closes_at)],
                      ['Parti le', group.departed_at && formatDate(group.departed_at)],
                      ['Arrivé le', group.arrived_at && formatDate(group.arrived_at)],
                      ['Coût réparti', group.total_cost && formatMoney(group.total_cost, group.currency_code), 'total'],
                    ]}
                  />
                </Panel>
              }
              aside={
                <>
                  {canEdit && group.status !== 'arrived' && group.status !== 'cancelled' && (
                    <Panel title="Actions">
                      <div className="flex flex-col gap-gutter-sm">
                        {open && (
                          <>
                            <Action
                              open="Clôturer"
                              openVariant="primary"
                              question={`Le coût est réparti selon ${group.transport_mode === 'air' ? 'le poids' : 'le volume'} de chaque expédition.`}
                              label="Clôturer"
                              fields={[{ name: 'total_cost', label: 'Coût total (USD)', type: 'amount', required: true }]}
                              submit={(body) => post(`${url}/close`, body)}
                            />
                            <Action open="Annuler le groupage" openVariant="danger" question="Les expéditions redeviennent indépendantes." label="Oui, annuler" variant="danger" submit={() => post(`${url}/cancel`)} />
                          </>
                        )}
                        {group.status === 'closed' && <Action open="Parti" openVariant="primary" question="Toutes les expéditions passent en transit et les clients voient l’étape." label="Confirmer le départ" fields={[location]} submit={(body) => put(`${url}/status`, { ...body, status: 'departed' })} />}
                        {group.status === 'departed' && <Action open="Arrivé" openVariant="primary" question="Toutes les expéditions passent à « Arrivée en RDC »." label="Confirmer l’arrivée" fields={[location]} submit={(body) => put(`${url}/status`, { ...body, status: 'arrived' })} />}
                      </div>
                    </Panel>
                  )}
                </>
              }
            >
              <Panel
                title="Expéditions"
                action={open && canEdit && (
                  <Action
                    open="Ajouter une expédition"
                    question="Seulement une expédition en préparation, avec le même transport."
                    label="Ajouter"
                    fields={[{ name: 'shipment_id', label: 'Expédition', type: 'lookup', required: true, wide: true, search: searchShipments }]}
                    submit={({ shipment_id }) => put(`${url}/shipments/${String(shipment_id)}`, {})}
                  />
                )}
              >
                {group.shipments.length === 0 && <p className="text-light-on-surface-variant">Aucune expédition pour le moment.</p>}
                <RowList flush>
                  {group.shipments.map((member) => (
                    <RowCard key={member.shipment_id} to={`/admin/expeditions/${member.shipment_id}`} title={`${member.customer_name} · ${member.order_number}`} lines={[member.shipment_number, measures(member), member.cost_share && `Part du coût : ${formatMoney(member.cost_share, group.currency_code)}`]}>
                      {open && canEdit && <ConfirmAction label="Retirer" question={`Retirer ${member.shipment_number} de ce groupage ?`} confirm="Oui, retirer" action={() => remove(`${url}/shipments/${member.shipment_id}`)} />}
                    </RowCard>
                  ))}
                </RowList>
              </Panel>
              {open && canEdit ? (
                <Panel title="Modifier">
                  <RecordForm label="Enregistrer" fields={groupFields(carriers)} initial={{ ...toRow(group, ['transport_mode', 'shipping_partner_id', 'notes']), closes_at: group.closes_at?.slice(0, 10) ?? '' }} submit={(body) => put(url, body)} />
                </Panel>
              ) : group.notes && <Panel title="Notes"><p className="whitespace-pre-line">{group.notes}</p></Panel>}
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
