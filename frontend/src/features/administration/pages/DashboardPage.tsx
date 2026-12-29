import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError } from '@/components/shared/Notice'
import { Card } from '@/components/ui/Card'
import { PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { orderStatus } from '@/constants/orderStatus'
import { inquiryStatuses, purchaseStatuses, shipmentStatuses } from '@/constants/statuses'
import { useSession } from '@/features/auth/hooks/useSession'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get } from '@/services/request'
import { formatMoney } from '@/utils/money'
import type { AdminDashboard } from '../types'

export function DashboardPage() {
  usePageMeta({ title: 'Tableau de bord', noindex: true })
  const { data: user } = useSession()
  const { data, error, refetch } = useQuery({ queryKey: ['/admin/dashboard'], queryFn: () => get<AdminDashboard>('/admin/dashboard') })

  if (error) return <LoadError error={error} onRetry={refetch} />
  if (!data) return <p role="status">Chargement…</p>

  const { by_status: counts, alerts, payments, customers } = data
  const count = (section: Record<string, number> | null, status: string) => section && (section[status] ?? 0)
  // Une valeur null : pas la permission de lire cette section.
  const todo = [
    { label: 'Demandes sans responsable', value: alerts.unassigned_inquiries, to: '/admin/demandes' },
    { label: 'Messages à répondre', value: count(counts.conversations, 'open'), to: '/admin/messages?statut=open' },
    { label: 'Devis à envoyer', value: count(counts.quotes, 'draft'), to: '/admin/devis?statut=draft' },
    { label: 'Paiements à vérifier', value: alerts.pending_payments, to: '/admin/paiements?statut=pending' },
    { label: 'Remboursements en cours', value: alerts.open_refunds, to: '/admin/remboursements' },
    { label: 'Achats à approuver', value: count(counts.purchases, 'pending_approval'), to: '/admin/achats?statut=pending_approval' },
    { label: 'Achats en difficulté', value: alerts.purchases_with_issue, to: '/admin/achats?etape=issue' },
  ].filter(({ value }) => value !== null)
  const figures = [
    payments && { label: 'Encaissé ce mois-ci', value: formatMoney(payments.received_this_month, 'USD') },
    payments && { label: 'En attente de vérification', value: formatMoney(payments.pending_amount, 'USD') },
    customers && { label: 'Clients', value: customers.total },
    customers && { label: 'Nouveaux clients ce mois-ci', value: customers.new_this_month },
  ].filter((figure) => figure !== null)
  const sections = [
    { title: 'Demandes', section: counts.inquiries, statuses: inquiryStatuses, to: '/admin/demandes' },
    { title: 'Commandes', section: counts.orders, statuses: orderStatus, to: '/admin/commandes' },
    { title: 'Achats en Chine', section: counts.purchases, statuses: purchaseStatuses, to: '/admin/achats' },
    { title: 'Expéditions', section: counts.shipments, statuses: shipmentStatuses, to: '/admin/expeditions' },
  ].filter(({ section }) => section !== null)

  return (
    <>
      <PageHead plain title="Tableau de bord" meta={user && `Bonjour ${user.first_name}`} />
      {todo.length > 0 && (
        <section className="mb-gutter-xl">
          <h2 className="mb-gutter-md font-title text-title-lg text-primary-navy">À traiter</h2>
          <ul className="grid grid-cols-2 gap-gutter-md md:grid-cols-3 2xl:grid-cols-4">
            {todo.map(({ label, value, to }) => (
              <li key={label} className="relative rounded-md border border-border-subtle bg-pure-white p-gutter-lg hover:border-express-orange">
                <p className={value ? 'font-headline text-headline-lg text-express-orange-text tabular-nums' : 'font-headline text-headline-lg text-light-on-surface-variant tabular-nums'}>{value}</p>
                <Link to={to} className="after:absolute after:inset-0">{label}</Link>
              </li>
            ))}
          </ul>
        </section>
      )}
      {figures.length > 0 && (
        <dl className="mb-gutter-xl grid grid-cols-2 gap-gutter-md xl:grid-cols-4">
          {figures.map(({ label, value }) => (
            <Card key={label}>
              <dt className="text-light-on-surface-variant">{label}</dt>
              <dd className="mt-gutter-xs font-headline text-headline-md text-primary-navy tabular-nums">{value}</dd>
            </Card>
          ))}
        </dl>
      )}
      <div className="grid items-start gap-gutter-lg md:grid-cols-2">
        {sections.map(({ title, section, statuses, to }) => {
          const rows = Object.keys(statuses).filter((status) => section![status])
          return (
            <Panel key={title} title={title}>
              {rows.length === 0 ? <p className="text-light-on-surface-variant">Rien pour le moment.</p> : (
                <ul>
                  {rows.map((status) => (
                    <li key={status}>
                      <Link to={`${to}?statut=${status}`} className="flex min-h-11 items-center justify-between rounded hover:bg-soft-gray focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none">
                        <StatusBadge of={statuses} value={status} />
                        <span className="font-title text-title-md tabular-nums">{section![status]}</span>
                      </Link>
                    </li>
                  ))}
                </ul>
              )}
            </Panel>
          )
        })}
      </div>
    </>
  )
}
