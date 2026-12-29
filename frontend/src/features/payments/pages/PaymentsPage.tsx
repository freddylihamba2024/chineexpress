import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { labelOptions, paymentStatuses, statusOptions } from '@/constants/statuses'
import { formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { purposeLabel } from '../status'
import type { StaffPaymentRow } from '../types/staff'

export function PaymentsPage() {
  return (
    <ListPage<StaffPaymentRow>
      title="Paiements"
      help="Aucun paiement n’est confirmé sans vérification."
      url="/admin/payments"
      search="Paiement, référence, commande ou client"
      filters={[
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(paymentStatuses, ['pending', 'successful', 'failed', 'cancelled', 'refunded']) },
        { param: 'objet', api: 'purpose', label: 'Objet', options: labelOptions(purposeLabel) },
      ]}
      scopes={{ commande: 'order_id' }}
      empty="Aucun paiement"
      row={(payment) => (
        <RowCard
          key={payment.id}
          to={`/admin/paiements/${payment.id}`}
          title={`${payment.payment_number} · ${payment.customer_name}`}
          lines={[payment.order_number, purposeLabel[payment.purpose], payment.method, payment.transaction_reference, formatDateTime(payment.created_at)]}
          end={formatMoney(payment.amount, payment.currency_code)}
          badges={<StatusBadge of={paymentStatuses} value={payment.status} />}
        />
      )}
    />
  )
}
