import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { BackLink } from '@/components/shared/BackLink'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { FilesCard } from '@/components/shared/FilesCard'
import { PageState } from '@/components/shared/PageState'
import { PdfButton } from '@/components/shared/PdfButton'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { payUrl } from '@/constants/orderStatus'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDate } from '@/utils/date'
import { formatUsd, toCents } from '@/utils/money'
import { attachProof, cancelPayment, getPayment } from '../api/payments'
import { formatAmount, paymentStatus, purposeLabel } from '../status'

export function MyPaymentPage() {
  const id = Number(useParams().id)
  const client = useQueryClient()
  const { data: payment, error, refetch } = useQuery({ queryKey: ['me', 'payment', id], queryFn: () => getPayment(id) })
  usePageMeta({ title: payment ? `Paiement ${payment.payment_number}` : 'Paiement', noindex: true })

  if (!payment) return <PageState error={error} onRetry={refetch} back={{ to: '/compte/paiements', label: 'Mes paiements' }} />

  const status = paymentStatus[payment.status]
  const isPending = payment.status === 'pending'
  const rows = [
    ['Objet', purposeLabel[payment.purpose]],
    ['Moyen', payment.method],
    ['Valeur en dollars', payment.currency_code === 'CDF' && payment.order_currency_amount ? formatUsd(toCents(payment.order_currency_amount)) : null],
    ['Référence', payment.transaction_reference],
    ['Date', formatDate(payment.paid_at ?? payment.created_at)],
    ['Remboursé', toCents(payment.refunded_amount) > 0 ? formatAmount({ ...payment, amount: payment.refunded_amount }) : null],
  ].filter((row): row is [string, string] => Boolean(row[1]))

  async function attach(file: File) {
    await attachProof(id, file)
    await client.invalidateQueries({ queryKey: ['me', 'payment', id] })
  }

  return (
    <div className="flex max-w-3xl flex-col gap-gutter-xl">
      <div>
        <BackLink to="/compte/paiements">Mes paiements</BackLink>
        <Card className="mt-gutter-xs p-gutter-lg sm:p-gutter-xl">
          <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
            <h1 className="font-headline text-headline-md break-words text-primary-navy">Paiement {payment.payment_number}</h1>
            <Badge tone={status.tone}>{status.label}</Badge>
          </div>
          <p className="mt-gutter-sm">{status.text}</p>
          <Link to={`/compte/commandes/${payment.order_id}`} className="flex min-h-11 w-fit items-center text-express-orange-text underline">Commande {payment.order_number}</Link>
        </Card>
      </div>
      {payment.status === 'failed' && (
        <Card className="flex flex-col items-start gap-gutter-md p-gutter-xl">
          {payment.rejection_reason && <p className="break-words">Motif : {payment.rejection_reason}</p>}
          <Link to={payUrl(payment.order_id, payment.purpose)} className={buttonClass('primary', 'min-h-11')}>Déclarer à nouveau</Link>
        </Card>
      )}
      <Card className="p-gutter-lg sm:p-gutter-xl">
        <h2 className="text-light-on-surface-variant">Montant déclaré</h2>
        <p className="font-headline text-headline-md text-primary-navy tabular-nums">{formatAmount(payment)}</p>
        <dl className="mt-gutter-md grid gap-x-gutter-xl border-t border-border-subtle pt-gutter-sm sm:grid-cols-2">
          {rows.map(([label, value]) => (
            <div key={label} className="flex justify-between gap-gutter-lg py-gutter-sm sm:block">
              <dt className="text-light-on-surface-variant">{label}</dt>
              <dd className="min-w-0 text-right font-semibold break-words tabular-nums sm:text-left">{value}</dd>
            </div>
          ))}
        </dl>
      </Card>
      {(payment.status === 'successful' || payment.status === 'refunded') && <div className="w-fit"><PdfButton url={`/me/payments/${id}/pdf`} name={`recu-${payment.payment_number}`}>Télécharger le reçu en PDF</PdfButton></div>}
      <FilesCard title="Preuve de paiement" files={payment.files} onAttach={isPending ? attach : undefined} />
      {isPending && (
        <ConfirmAction label="Retirer cette déclaration" question="Retirer ce paiement déclaré par erreur ?" confirm="Oui, retirer" action={() => cancelPayment(id)} />
      )}
    </div>
  )
}
