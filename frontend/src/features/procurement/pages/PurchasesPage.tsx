import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { purchaseStatuses, purchaseSteps, statusOptions } from '@/constants/statuses'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { PurchaseRow } from '../types'

export function PurchasesPage() {
  return (
    <ListPage<PurchaseRow>
      title="Achats en Chine"
      help="Un achat se prépare depuis une commande."
      url="/admin/purchases"
      search="Achat, commande ou fournisseur"
      filters={[
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(purchaseStatuses) },
        { param: 'etape', api: 'step', label: 'Avancement', options: statusOptions(purchaseSteps) },
      ]}
      scopes={{ commande: 'order_id', fournisseur: 'supplier_id' }}
      empty="Aucun achat"
      row={(purchase) => (
        <RowCard
          key={purchase.id}
          to={`/admin/achats/${purchase.id}`}
          title={`${purchase.purchase_order_number} · ${purchase.supplier_name}`}
          detail={purchase.first_item}
          lines={[purchase.order_number, purchase.partner_name && `Partenaire Chine : ${purchase.partner_name}`, purchase.expected_ready_at && `Prêt le ${formatDate(purchase.expected_ready_at)}`]}
          end={formatMoney(purchase.total_amount, purchase.currency_code)}
          badges={<><StatusBadge of={purchaseStatuses} value={purchase.status} />{purchase.step !== 'pending' && <StatusBadge of={purchaseSteps} value={purchase.step} />}</>}
        />
      )}
    />
  )
}
