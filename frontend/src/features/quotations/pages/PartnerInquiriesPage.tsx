import { buttonClass } from '@/components/ui/buttonClass'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { inquiryStatuses, statusOptions } from '@/constants/statuses'
import { formatDate } from '@/utils/date'
import type { PartnerInquiryRow } from '../types/staff'

export function PartnerInquiriesPage() {
  return (
    <ListPage<PartnerInquiryRow>
      title="Demandes à traiter"
      help="Trouvez un fournisseur et proposez un prix."
      url="/partner/inquiries"
      search="Numéro ou produit"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(inquiryStatuses) }]}
      empty="Aucune demande ne vous est confiée"
      row={(item) => (
        <RowCard
          key={item.id}
          to={`/partenaire/demandes/${item.id}`}
          title={`${item.inquiry_number} · ${item.first_item ?? ''}${item.item_count > 1 ? ` (+ ${item.item_count - 1})` : ''}`}
          lines={[`Reçue le ${formatDate(item.submitted_at)}`]}
          badges={<StatusBadge of={inquiryStatuses} value={item.status} />}
        >
          {/* Toute la ligne est déjà un lien : ce bouton ne fait que montrer quoi faire. */}
          {item.status === 'supplier_search' && <span aria-hidden="true" className={buttonClass('primary', 'pointer-events-none min-h-11')}>Proposer un prix</span>}
        </RowCard>
      )}
    />
  )
}
