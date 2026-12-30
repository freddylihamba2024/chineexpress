import { useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { FilesCard } from '@/components/shared/FilesCard'
import { PdfButton } from '@/components/shared/PdfButton'
import { Action } from '@/components/workspace/Action'
import { Columns, Facts, PageHead, Panel, RowList, StatusBadge } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { paymentStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { useSession } from '@/features/auth/hooks/useSession'
import { post, postForm } from '@/services/request'
import { formatDate, formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { RefundCard } from '../components/RefundCard'
import { purposeLabel } from '../status'
import type { StaffPayment } from '../types/staff'

const back = { to: '/admin/paiements', label: 'Paiements' }

export function PaymentPage() {
  const { id } = useParams()
  const can = useCan()
  const { data: user } = useSession()
  const client = useQueryClient()

  return (
    <RecordView<StaffPayment> url={`/admin/payments/${id}`} title={({ payment_number }) => payment_number} back={back}>
      {(payment) => {
        const amount = formatMoney(payment.amount, payment.currency_code)
        const url = `/admin/payments/${payment.id}`
        const mine = payment.recorded_by_id !== null && payment.recorded_by_id === user?.id
        return (
          <>
            <PageHead
              title={payment.payment_number}
              back={back}
              badge={<StatusBadge of={paymentStatuses} value={payment.status} />}
              meta={<>{payment.customer_name} · {can('orders.view') ? <Link to={`/admin/commandes/${payment.order_id}`} className="underline">Commande {payment.order_number}</Link> : payment.order_number}</>}
            >
              {(payment.status === 'successful' || payment.status === 'refunded') && <PdfButton url={`/admin/payments/${payment.id}/pdf`} name={`recu-${payment.payment_number}`}>Reçu en PDF</PdfButton>}
            </PageHead>
            <Columns
              aside={
                <>
                  {payment.status === 'pending' && can('payments.validate') && (
                    <Panel title="Vérification" help="Contrôlez d’abord que l’argent est arrivé sur votre compte.">
                      {mine && <p className="mb-gutter-md rounded bg-soft-gray p-gutter-md">Vous avez saisi ce paiement : une autre personne doit le confirmer.</p>}
                      <div className="flex flex-wrap gap-gutter-sm">
                        {!mine && <Action open="Confirmer le paiement" openVariant="primary" question={`Vous avez bien reçu ${amount} ?`} label="Oui, reçu" variant="primary" submit={() => post(`${url}/confirm`)} />}
                        <Action open="Rejeter" openVariant="danger" label="Rejeter" variant="danger" fields={[{ name: 'reason', label: 'Motif envoyé au client', type: 'textarea', required: true }]} submit={(body) => post(`${url}/reject`, body)} />
                      </div>
                    </Panel>
                  )}
                  {payment.status === 'successful' && can('payments.create') && (
                    <Panel title="Rembourser">
                      <Action
                        open="Demander un remboursement"
                        label="Demander"
                        fields={[{ name: 'amount', label: `Montant (${payment.currency_code})`, type: 'amount', required: true }, { name: 'reason', label: 'Motif', type: 'textarea', required: true }]}
                        submit={(body) => post(`${url}/refunds`, body)}
                      />
                    </Panel>
                  )}
                </>
              }
            >
              <Panel title="Détail">
                <Facts
                  rows={[
                    ['Montant', <strong key="amount">{amount}</strong>],
                    ['Objet', purposeLabel[payment.purpose]],
                    ['Moyen', payment.method],
                    ['Référence', payment.transaction_reference],
                    ['Payé le', payment.paid_at && formatDate(payment.paid_at)],
                    ['Valeur en USD', payment.currency_code !== 'USD' && payment.order_currency_amount && formatMoney(payment.order_currency_amount, 'USD')],
                    ['Taux appliqué', payment.currency_code !== 'USD' && payment.exchange_rate && `1 $ = ${Number(payment.exchange_rate).toLocaleString('fr-FR')} ${payment.currency_code}`],
                    ['Saisi par', payment.recorded_by ?? 'Le client'],
                    ['Vérifié', payment.verified_at && [formatDateTime(payment.verified_at), payment.verified_by].filter(Boolean).join(', ')],
                    ['Motif du rejet', payment.rejection_reason],
                  ]}
                />
              </Panel>
              <FilesCard
                title="Justificatifs"
                files={payment.files}
                onAttach={can('payments.create') ? async (file) => {
                  await postForm(`${url}/files`, {}, file)
                  await client.invalidateQueries({ queryKey: [url] })
                } : undefined}
              />
              {payment.refunds.length > 0 && <Panel title="Remboursements"><RowList flush>{payment.refunds.map((refund) => <RefundCard key={refund.id} refund={refund} />)}</RowList></Panel>}
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
