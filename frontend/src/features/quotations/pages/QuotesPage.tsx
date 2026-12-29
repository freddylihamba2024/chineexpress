import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { quoteStatuses, statusOptions } from '@/constants/statuses'
import { formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { StaffQuoteRow } from '../types/staff'

export function QuotesPage() {
  return (
    <ListPage<StaffQuoteRow>
      title="Devis"
      help="Un devis se prépare depuis une demande."
      url="/admin/quotes"
      search="Devis, demande ou client"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(quoteStatuses) }]}
      empty="Aucun devis"
      row={(quote) => (
        <RowCard
          key={quote.id}
          to={`/admin/devis/${quote.id}`}
          title={`${quote.quote_number} · ${quote.customer_name}`}
          lines={[quote.inquiry_number, formatDateTime(quote.created_at), quote.created_by]}
          end={formatMoney(quote.total_amount, 'USD')}
          badges={<StatusBadge of={quoteStatuses} value={quote.status} />}
        />
      )}
    />
  )
}
