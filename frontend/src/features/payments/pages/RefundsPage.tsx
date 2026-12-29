import { ListPage } from '@/components/workspace/ListPage'
import { refundStatuses, statusOptions } from '@/constants/statuses'
import { RefundCard } from '../components/RefundCard'
import type { Refund } from '../types/staff'

export function RefundsPage() {
  return (
    <ListPage<Refund>
      title="Remboursements"
      help="Un remboursement se demande depuis un paiement confirmé."
      url="/admin/refunds"
      filters={[{ param: 'statut', api: 'status', label: 'Statut', options: statusOptions(refundStatuses) }]}
      empty="Aucun remboursement"
      row={(refund) => <RefundCard key={refund.id} refund={refund} linked />}
    />
  )
}
