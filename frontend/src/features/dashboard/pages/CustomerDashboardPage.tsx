import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError } from '@/components/shared/Notice'
import { OrderList } from '@/components/shared/OrderList'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatUsd, toCents } from '@/utils/money'
import { getCustomerDashboard } from '../api/customerDashboard'

export function CustomerDashboardPage() {
  usePageMeta({ title: 'Mon espace', noindex: true })
  const { data, error, refetch } = useQuery({ queryKey: ['me', 'dashboard'], queryFn: getCustomerDashboard })

  if (error) return <LoadError error={error} onRetry={refetch} />

  const figures = [
    { label: 'Demandes en cours', value: data?.open_inquiries, to: '/compte/demandes' },
    { label: 'Devis à valider', value: data?.quotes_to_answer, to: '/compte/devis' },
    { label: 'Commandes en cours', value: data?.active_orders, to: '/compte/commandes' },
    { label: 'Reste à payer', value: data && formatUsd(toCents(data.amount_due)), to: '/compte/paiements/nouveau' },
  ]

  return (
    <>
      <h1 className="font-headline text-headline-md text-primary-navy">Mon espace</h1>
      <p className="mt-gutter-xs mb-gutter-xl text-light-on-surface-variant">Suivez vos demandes, vos devis et vos commandes.</p>
      <dl aria-busy={!data} className="grid grid-cols-2 gap-gutter-md xl:grid-cols-4">
        {figures.map(({ label, value, to }) => (
          <Card key={label} className="relative">
            <dt className="font-label text-label-md text-light-on-surface-variant">
              <Link to={to} className="after:absolute after:inset-0 hover:underline">{label}</Link>
            </dt>
            <dd className="mt-gutter-xs font-headline text-headline-md text-primary-navy tabular-nums">{value ?? '…'}</dd>
          </Card>
        ))}
      </dl>
      {data && data.quotes_to_answer > 0 && (
        <Card className="mt-gutter-xl flex flex-col items-start justify-between gap-gutter-md p-gutter-xl sm:flex-row sm:items-center">
          <p className="font-title text-title-lg text-primary-navy">
            {data.quotes_to_answer > 1 ? `${data.quotes_to_answer} devis attendent votre réponse.` : 'Un devis attend votre réponse.'}
          </p>
          <Link to="/compte/devis" className={buttonClass()}>Voir mes devis</Link>
        </Card>
      )}
      {data && data.recent_orders.length > 0 && (
        <section className="mt-gutter-xl">
          <h2 className="mb-gutter-md font-headline text-headline-sm text-primary-navy">Commandes récentes</h2>
          <OrderList orders={data.recent_orders} />
        </section>
      )}
      {data?.open_inquiries === 0 && data.quotes_to_answer === 0 && (
        <Card className="mt-gutter-xl flex flex-col items-start gap-gutter-md p-gutter-xl">
          <p className="text-body-md">Vous n’avez aucune demande en cours.</p>
          <Link to="/catalogue" className={buttonClass()}>Explorer le catalogue</Link>
        </Card>
      )}
    </>
  )
}
