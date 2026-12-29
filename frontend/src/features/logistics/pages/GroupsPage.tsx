import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { Action } from '@/components/workspace/Action'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { groupStatuses, labelOf, statusOptions, transportModes } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post } from '@/services/request'
import { partnersQuery } from '@/services/staff'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { groupFields } from '../groupFields'
import { measures } from '../measures'
import type { Group, GroupRow } from '../types'

export function GroupsPage() {
  const can = useCan()
  const navigate = useNavigate()
  const { data: carriers = [] } = useQuery(partnersQuery)

  return (
    <ListPage<GroupRow>
      title="Groupages"
      help="Plusieurs expéditions dans un même départ, avec un coût partagé."
      url="/admin/shipment-groups"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(groupStatuses) }]}
      actions={can('shipments.create') && <Action open="Nouveau groupage" openVariant="primary" label="Ouvrir" fields={groupFields(carriers)} initial={{ transport_mode: 'sea' }} submit={(body) => post<Group>('/admin/shipment-groups', body)} onDone={({ id }) => navigate(`/admin/groupages/${id}`)} />}
      empty="Aucun groupage"
      row={(group) => (
        <RowCard
          key={group.id}
          to={`/admin/groupages/${group.id}`}
          title={`${group.group_number} · ${labelOf(transportModes, group.transport_mode)}`}
          lines={[group.carrier, `${group.shipment_count} expédition${group.shipment_count > 1 ? 's' : ''}`, measures(group), group.closes_at && `Limite : ${formatDate(group.closes_at)}`]}
          end={group.total_cost && formatMoney(group.total_cost, group.currency_code)}
          badges={<StatusBadge of={groupStatuses} value={group.status} />}
        />
      )}
    />
  )
}
