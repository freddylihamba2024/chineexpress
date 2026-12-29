import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { inquiryStatuses, statusOptions } from '@/constants/statuses'
import { formatDateTime } from '@/utils/date'
import type { StaffInquiryRow } from '../types/staff'

export function InquiriesPage() {
  return (
    <ListPage<StaffInquiryRow>
      title="Demandes"
      url="/admin/inquiries"
      search="Numéro, client ou produit"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(inquiryStatuses) }]}
      scopes={{ client: 'customer_id' }}
      empty="Aucune demande"
      row={(item) => (
        <RowCard
          key={item.id}
          to={`/admin/demandes/${item.id}`}
          title={`${item.inquiry_number} · ${item.customer_name}`}
          detail={item.first_item && `${item.first_item}${item.item_count > 1 ? ` + ${item.item_count - 1}` : ''}`}
          lines={[
            formatDateTime(item.submitted_at),
            item.assigned_name ? `Responsable : ${item.assigned_name}` : 'Sans responsable',
            item.partner_name && `Partenaire Chine : ${item.partner_name}`,
          ]}
          badges={<StatusBadge of={inquiryStatuses} value={item.status} />}
        />
      )}
    />
  )
}
