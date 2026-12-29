import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { formatDate } from '@/utils/date'
import { listPayments } from '../api/payments'
import { formatAmount, paymentStatus, purposeLabel } from '../status'

export function MyPaymentsPage() {
  usePageMeta({ title: 'Mes paiements', noindex: true })
  const page = usePageNumber()
  const asked = useSearchParams()[0].get('commande') ?? ''
  const orderId = /^[1-9]\d{0,9}$/.test(asked) ? Number(asked) : undefined
  const { data, error, refetch } = useQuery({
    queryKey: ['me', 'payments', { page, orderId }],
    queryFn: () => listPayments({ page, ...(orderId && { order_id: orderId }) }),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <div className="mb-gutter-xl flex flex-wrap items-center justify-between gap-gutter-md">
        <h1 className="font-headline text-headline-md text-primary-navy">Mes paiements</h1>
        <Link to={`/compte/paiements/nouveau${orderId ? `?commande=${orderId}` : ''}`} className={buttonClass('primary', 'min-h-11')}>Payer une commande</Link>
      </div>
      {orderId && (
        <p className="mb-gutter-lg">
          Paiements d’une seule commande. <Link to="/compte/paiements" className="text-express-orange-text underline">Tout afficher</Link>
        </p>
      )}
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title="Aucun paiement pour le moment">
          <p className="text-light-on-surface-variant">Vos paiements déclarés et leur vérification apparaîtront ici.</p>
        </Notice>
      ) : (
        <>
          <ul className="flex flex-col gap-gutter-md">
            {data.rows.map((payment) => (
              <li key={payment.id} className="relative flex items-start justify-between gap-gutter-lg rounded-md border border-border-subtle bg-pure-white p-gutter-lg hover:border-express-orange">
                <div className="min-w-0">
                  <Link to={`/compte/paiements/${payment.id}`} className="font-title text-title-md text-primary-navy tabular-nums after:absolute after:inset-0">
                    {formatAmount(payment)}
                  </Link>
                  <p>{purposeLabel[payment.purpose]}</p>
                  <p className="text-light-on-surface-variant">{payment.order_number}, {formatDate(payment.paid_at ?? payment.created_at)}</p>
                  {payment.status === 'failed' && payment.rejection_reason && <p className="break-words text-error">Motif : {payment.rejection_reason}</p>}
                </div>
                <span className="flex shrink-0"><Badge tone={paymentStatus[payment.status].tone}>{paymentStatus[payment.status].label}</Badge></span>
              </li>
            ))}
          </ul>
          <Pagination
            page={page}
            pages={Math.ceil(data.total / data.perPage)}
            link={(next) => `/compte/paiements?${new URLSearchParams({ ...(orderId && { commande: String(orderId) }), page: String(next) })}`}
          />
        </>
      )}
    </>
  )
}
