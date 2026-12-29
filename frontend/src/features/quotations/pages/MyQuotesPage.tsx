import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { listQuotes } from '../api/quotations'
import { QuoteList } from '../components/QuoteList'

export function MyQuotesPage() {
  usePageMeta({ title: 'Mes devis', noindex: true })
  const page = usePageNumber()
  const { data, error, refetch } = useQuery({
    queryKey: ['me', 'quotes', { page }],
    queryFn: () => listQuotes({ page }),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <h1 className="mb-gutter-xl font-headline text-headline-md text-primary-navy">Mes devis</h1>
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title="Aucun devis pour le moment">
          <p className="text-light-on-surface-variant">Vos devis apparaîtront ici dès que notre équipe aura étudié vos demandes.</p>
          <Link to="/compte/demandes" className={buttonClass('secondary')}>Voir mes demandes</Link>
        </Notice>
      ) : (
        <>
          <QuoteList quotes={data.rows} />
          <Pagination page={page} pages={Math.ceil(data.total / data.perPage)} link={(next) => `/compte/devis?page=${next}`} />
        </>
      )}
    </>
  )
}
