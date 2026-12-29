import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { Badge } from '@/components/ui/Badge'
import { conversationStatuses, statusOptions } from '@/constants/statuses'
import { formatDateTime } from '@/utils/date'
import type { StaffConversation } from '../types'

export function ConversationsPage() {
  return (
    <ListPage<StaffConversation>
      title="Messages"
      url="/admin/conversations"
      search="Client, sujet ou commande"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(conversationStatuses) }]}
      empty="Aucun message"
      row={(item) => (
        <RowCard
          key={item.id}
          to={`/admin/messages/${item.id}`}
          title={`${item.customer_name} · ${item.subject ?? 'Message'}`}
          detail={item.order_number}
          lines={[formatDateTime(item.updated_at), item.assigned_name ? `Responsable : ${item.assigned_name}` : 'Sans responsable', item.last_message]}
          badges={<>{item.unread > 0 && <Badge tone="accent">{item.unread > 1 ? `${item.unread} nouveaux` : 'Nouveau'}</Badge>}<StatusBadge of={conversationStatuses} value={item.status} /></>}
        />
      )}
    />
  )
}
