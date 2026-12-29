import { useQuery } from '@tanstack/react-query'
import { Panel, RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import { quoteStatuses } from '@/constants/statuses'
import { getPage } from '@/services/request'
import { formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { StaffQuoteRow } from '../types/staff'

export function InquiryQuotes({ inquiryId }: { inquiryId: number }) {
  const params = { inquiry_id: inquiryId }
  const { data } = useQuery({ queryKey: ['/admin/quotes', params], queryFn: () => getPage<StaffQuoteRow>('/admin/quotes', params) })
  if (!data) return null

  return (
    <Panel title="Devis">
      {data.rows.length === 0 && <p className="text-light-on-surface-variant">Aucun devis pour cette demande.</p>}
      <RowList flush>
        {data.rows.map((quote) => (
          <RowCard key={quote.id} to={`/admin/devis/${quote.id}`} title={quote.quote_number} lines={[formatDateTime(quote.created_at)]} end={formatMoney(quote.total_amount, 'USD')} badges={<StatusBadge of={quoteStatuses} value={quote.status} />} />
        ))}
      </RowList>
    </Panel>
  )
}
