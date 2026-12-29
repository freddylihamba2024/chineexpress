import { useQuery } from '@tanstack/react-query'
import { useNavigate, useSearchParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { Card } from '@/components/ui/Card'
import { PageHead, Panel } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { labelOptions } from '@/constants/statuses'
import { usePageMeta } from '@/hooks/usePageMeta'
import { getReference } from '@/services/reference'
import { postForm } from '@/services/request'
import { orderQuery } from '@/services/staff'
import { today } from '@/utils/date'
import { cn } from '@/utils/cn'
import { formatMoney, toCents } from '@/utils/money'
import { purposeLabel } from '../status'

/** Paiement reçu en main propre ou par virement, saisi par l'équipe puis vérifié comme les autres. */
export function RecordPaymentPage() {
  usePageMeta({ title: 'Saisir un paiement', noindex: true })
  const id = Number(useSearchParams()[0].get('commande')) || 0
  const navigate = useNavigate()
  const { data: order, error, refetch } = useQuery(orderQuery(id))
  const { data: reference } = useQuery({ queryKey: ['reference'], queryFn: getReference })
  const back = { to: id ? `/admin/commandes/${id}` : '/admin/commandes', label: 'Retour à la commande' }

  if (!order || !reference) return <PageState error={error} onRetry={refetch} back={back} />

  return (
    <>
      <PageHead title="Saisir un paiement reçu" back={back} meta={`${order.order_number} · ${order.customer_name}`} />
      <dl className="mb-gutter-lg grid gap-gutter-lg sm:grid-cols-2">
        {[
          { label: 'Marchandise et frais', note: 'Hors transport international', due: order.amount_due },
          { label: 'Transport international', note: 'Facturé séparément', due: order.shipping_due },
        ].map(({ label, note, due }) => (
          <Card key={label} className="flex items-center justify-between gap-gutter-md">
            <dt>
              <span className="block text-body-sm text-light-on-surface-variant">Reste à payer</span>
              <span className="block font-title text-title-md text-primary-navy">{label}</span>
              <span className="block text-body-sm text-light-on-surface-variant">{note}</span>
            </dt>
            <dd className={cn('shrink-0 font-headline text-headline-sm tabular-nums', toCents(due) > 0 ? 'text-express-orange-text' : 'text-primary-navy')}>{formatMoney(due, 'USD')}</dd>
          </Card>
        ))}
      </dl>
      <Panel title="Détails du versement" className="max-w-4xl" help="Il restera « À vérifier » jusqu’à sa confirmation.">
          <RecordForm
            label="Enregistrer le paiement"
            variant="primary"
            fields={[
              { name: 'purpose', label: 'Objet', type: 'select', required: true, options: labelOptions(purposeLabel) },
              { name: 'payment_method_id', label: 'Moyen de paiement', type: 'select', required: true, options: reference.payment_methods.map(({ id: method, name }) => [String(method), name]) },
              { name: 'amount', label: 'Montant', type: 'amount', required: true },
              { name: 'currency_code', label: 'Devise', type: 'select', required: true, options: [['USD', 'Dollar (USD)'], ['CDF', 'Franc congolais (CDF)']] },
              { name: 'transaction_reference', label: 'Référence', hint: 'Obligatoire sauf en espèces.' },
              { name: 'paid_at', label: 'Date du paiement', type: 'date' },
              { name: 'file', label: 'Justificatif', type: 'file', wide: true },
            ]}
            initial={{ purpose: 'merchandise', currency_code: 'USD', paid_at: today() }}
            submit={(body, file) => postForm<{ id: number }>(`/admin/orders/${id}/payments`, body as Record<string, string>, file)}
            onDone={(payment) => navigate(`/admin/paiements/${payment.id}`)}
          />
      </Panel>
    </>
  )
}
