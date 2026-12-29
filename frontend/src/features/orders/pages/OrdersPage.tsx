import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { orderStatus } from '@/constants/orderStatus'
import { orderPaymentStatuses, statusOptions } from '@/constants/statuses'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { StaffOrderRow } from '../types/staff'

export function OrdersPage() {
  return (
    <ListPage<StaffOrderRow>
      title="Commandes"
      url="/admin/orders"
      search="Numéro, client ou produit"
      filters={[
        { param: 'statut', api: 'status', label: 'Étape', options: statusOptions(orderStatus) },
        { param: 'paiement', api: 'payment_status', label: 'Paiement', options: statusOptions(orderPaymentStatuses) },
      ]}
      scopes={{ client: 'customer_id' }}
      empty="Aucune commande"
      row={(order) => (
        <RowCard
          key={order.id}
          to={`/admin/commandes/${order.id}`}
          title={`${order.order_number} · ${order.customer_name}`}
          detail={order.first_item && `${order.first_item}${order.item_count > 1 ? ` + ${order.item_count - 1}` : ''}`}
          lines={[formatDate(order.created_at)]}
          alert={order.shipping_amount === null && order.status !== 'cancelled' && 'Transport à fixer'}
          end={formatMoney(order.total_amount, 'USD')}
          badges={<><StatusBadge of={orderPaymentStatuses} value={order.payment_status} /><StatusBadge of={orderStatus} value={order.status} /></>}
        />
      )}
    />
  )
}
