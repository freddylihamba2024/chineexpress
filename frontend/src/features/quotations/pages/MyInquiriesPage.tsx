import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { formatDate } from '@/utils/date'
import { listInquiries } from '../api/quotations'
import { inquiryStatus } from '../status'

export function MyInquiriesPage() {
  usePageMeta({ title: 'Mes demandes', noindex: true })
  const page = usePageNumber()
  const { data, error, refetch } = useQuery({
    queryKey: ['me', 'inquiries', page],
    queryFn: () => listInquiries(page),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <div className="mb-gutter-xl flex flex-wrap items-center justify-between gap-gutter-md">
        <h1 className="font-headline text-headline-md text-primary-navy">Mes demandes</h1>
        {/* Une demande part du panier : la liste vide propose déjà le catalogue. */}
        {data && data.total > 0 && <Link to="/catalogue" className={buttonClass('primary', 'min-h-11')}>Nouvelle demande</Link>}
      </div>
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title="Aucune demande pour le moment">
          <p className="text-light-on-surface-variant">Remplissez votre panier, puis demandez un devis.</p>
          <Link to="/catalogue" className={buttonClass()}>Explorer le catalogue</Link>
        </Notice>
      ) : (
        <>
          <ul className="flex flex-col gap-gutter-md">
            {data.rows.map(({ id, inquiry_number, status, first_item, item_count, submitted_at }) => (
              <li key={id} className="relative flex items-center justify-between gap-gutter-lg rounded-md border border-border-subtle bg-pure-white p-gutter-lg sm:px-gutter-xl hover:border-express-orange">
                <div className="min-w-0">
                  <Link to={`/compte/demandes/${id}`} className="font-title text-title-md text-primary-navy after:absolute after:inset-0">
                    {inquiry_number}
                  </Link>
                  <p className="break-words">
                    {first_item}
                    {item_count > 1 && ` et ${item_count - 1} autre${item_count > 2 ? 's' : ''}`}
                  </p>
                  <p className="text-light-on-surface-variant">Envoyée le {formatDate(submitted_at)}</p>
                </div>
                <span className="flex shrink-0"><Badge tone={inquiryStatus[status].tone}>{inquiryStatus[status].label}</Badge></span>
              </li>
            ))}
          </ul>
          <Pagination page={page} pages={Math.ceil(data.total / data.perPage)} link={(next) => `/compte/demandes?page=${next}`} />
        </>
      )}
    </>
  )
}
