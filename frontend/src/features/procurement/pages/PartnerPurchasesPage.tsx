import { buttonClass } from '@/components/ui/buttonClass'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { purchaseSteps, statusOptions } from '@/constants/statuses'
import { formatDate, isPast } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { PartnerPurchaseRow } from '../types'

/** Étapes avant « Marchandise prête » : seules elles peuvent être en retard. */
const preparing = ['pending', 'supplier_payment', 'supplier_confirmed', 'in_preparation']

export function PartnerPurchasesPage() {
  return (
    <ListPage<PartnerPurchaseRow>
      title="Achats à réaliser"
      help="Tenez à jour l’avancement chez le fournisseur."
      url="/partner/purchases"
      search="Achat ou fournisseur"
      filters={[{ param: 'etape', api: 'step', label: 'Avancement', options: statusOptions(purchaseSteps) }]}
      empty="Aucun achat ne vous est confié"
      row={(purchase) => (
        <RowCard
          key={purchase.id}
          to={`/partenaire/achats/${purchase.id}`}
          title={`${purchase.purchase_order_number} · ${purchase.supplier_name}`}
          detail={purchase.first_item}
          lines={[
            `Demande ${purchase.inquiry_number}`,
            purchase.supplier_order_reference && `Réf. fournisseur ${purchase.supplier_order_reference}`,
            purchase.expected_ready_at && `Prêt le ${formatDate(purchase.expected_ready_at)}`,
          ]}
          alert={preparing.includes(purchase.step) && purchase.expected_ready_at !== null && isPast(purchase.expected_ready_at) && 'En retard'}
          muted={purchase.step === 'shipped'}
          end={formatMoney(purchase.total_amount, purchase.currency_code)}
          badges={<StatusBadge of={purchaseSteps} value={purchase.step} />}
        >
          {/* Toute la ligne est déjà un lien : ce bouton ne fait que montrer quoi faire. */}
          {purchase.step !== 'shipped' && <span aria-hidden="true" className={buttonClass('outline', 'pointer-events-none min-h-11')}>Mettre à jour</span>}
        </RowCard>
      )}
    />
  )
}
