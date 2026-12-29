import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError } from '@/components/shared/Notice'
import { buttonClass } from '@/components/ui/buttonClass'
import { Columns, PageHead, Panel, RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import { inquiryStatuses, purchaseSteps } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { useSession } from '@/features/auth/hooks/useSession'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get, getPage } from '@/services/request'
import { formatDate } from '@/utils/date'
import type { PartnerDashboard, PartnerPurchaseRow } from '../types'

const SHOWN = 4
const seeAll = 'flex min-h-11 items-center font-semibold text-express-orange-text hover:underline'

function Inquiries() {
  const { data, error, refetch } = useQuery({
    queryKey: ['/partner/inquiries', 'dashboard'],
    queryFn: () => getPage<{ id: number; inquiry_number: string; status: string; first_item: string | null; submitted_at: string }>('/partner/inquiries', { status: 'supplier_search', per_page: SHOWN }),
  })

  return (
    <Panel title="Demandes à traiter" action={<Link to="/partenaire/demandes" className={seeAll}>Voir toutes les demandes</Link>}>
      {error ? <LoadError error={error} onRetry={refetch} /> : data?.rows.length === 0 ? <p className="text-light-on-surface-variant">Aucune demande à traiter.</p> : (
        <RowList flush>
          {data?.rows.map((item) => (
            <RowCard key={item.id} to={`/partenaire/demandes/${item.id}`} title={item.inquiry_number} detail={item.first_item} lines={[`Reçue le ${formatDate(item.submitted_at)}`]} badges={<StatusBadge of={inquiryStatuses} value={item.status} />}>
              {/* Toute la ligne est déjà un lien : ce bouton ne fait que montrer quoi faire. */}
              <span aria-hidden="true" className={buttonClass('primary', 'pointer-events-none min-h-11')}>Proposer un prix</span>
            </RowCard>
          ))}
        </RowList>
      )}
    </Panel>
  )
}

function Purchases() {
  // L'API ne filtre que sur une étape : les achats expédiés sont retirés ici.
  const { data, error, refetch } = useQuery({ queryKey: ['/partner/purchases', 'dashboard'], queryFn: () => getPage<PartnerPurchaseRow>('/partner/purchases', { per_page: 50 }) })
  const rows = data?.rows.filter(({ step }) => step !== 'shipped').slice(0, SHOWN)

  return (
    <Panel title="Achats à mettre à jour" action={<Link to="/partenaire/achats" className={seeAll}>Voir tous les achats</Link>}>
      {error ? <LoadError error={error} onRetry={refetch} /> : rows?.length === 0 ? <p className="text-light-on-surface-variant">Aucun achat en cours.</p> : (
        <RowList flush>
          {rows?.map((purchase) => (
            <RowCard key={purchase.id} to={`/partenaire/achats/${purchase.id}`} title={purchase.purchase_order_number} lines={[purchase.supplier_name, purchase.first_item]} badges={<StatusBadge of={purchaseSteps} value={purchase.step} />}>
              <span aria-hidden="true" className={buttonClass('secondary', 'pointer-events-none min-h-11')}>Mettre à jour</span>
            </RowCard>
          ))}
        </RowList>
      )}
    </Panel>
  )
}

export function PartnerDashboardPage() {
  usePageMeta({ title: 'Espace partenaire', noindex: true })
  const { data: user } = useSession()
  const can = useCan()
  const { data, error, refetch } = useQuery({ queryKey: ['/partner/dashboard'], queryFn: () => get<PartnerDashboard>('/partner/dashboard') })
  const figures = [
    { label: 'Demandes en cours', value: data?.inquiries_in_progress, to: '/partenaire/demandes' },
    { label: 'Demandes sans proposition', value: data?.inquiries_without_quote, to: '/partenaire/demandes', urgent: true },
    { label: 'Achats en cours', value: data?.purchases_in_progress, to: '/partenaire/achats' },
    { label: 'Marchandises prêtes', value: data?.purchases_ready, to: '/partenaire/achats?etape=goods_ready' },
    { label: 'Achats en retard', value: data?.purchases_late, to: '/partenaire/achats', urgent: true },
    { label: 'Difficultés signalées', value: data?.purchases_with_issue, to: '/partenaire/achats?etape=issue', urgent: true },
  ]

  return (
    <>
      <PageHead plain title="Tableau de bord" meta={user && `Bonjour ${user.first_name}`} />
      {error ? <LoadError error={error} onRetry={refetch} /> : (
        <ul aria-busy={!data} className="grid grid-cols-2 gap-gutter-md md:grid-cols-3">
          {figures.map(({ label, value, to, urgent }) => (
            <li key={label} className="relative rounded-md border border-border-subtle bg-pure-white p-gutter-lg hover:border-express-orange">
              <p className={`font-headline text-headline-lg tabular-nums ${urgent && value ? 'text-express-orange-text' : 'text-primary-navy'}`}>{value ?? '…'}</p>
              <Link to={to} className="after:absolute after:inset-0">{label}</Link>
            </li>
          ))}
        </ul>
      )}
      <div className="mt-gutter-lg">
        <Columns aside={can('purchases.view_assigned') && <Purchases />}>{can('inquiries.view_assigned') && <Inquiries />}</Columns>
      </div>
    </>
  )
}
