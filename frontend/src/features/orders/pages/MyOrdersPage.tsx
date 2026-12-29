import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import { SelectField } from '@/components/forms/SelectField'
import { LoadError, Notice } from '@/components/shared/Notice'
import { OrderList } from '@/components/shared/OrderList'
import { Pagination } from '@/components/shared/Pagination'
import { buttonClass } from '@/components/ui/buttonClass'
import { orderStatus } from '@/constants/orderStatus'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { listOrders } from '@/services/orders'
import type { OrderStatus } from '@/types/order'

const isStatus = (value: string | null): value is OrderStatus => value !== null && Object.hasOwn(orderStatus, value)

export function MyOrdersPage() {
  usePageMeta({ title: 'Mes commandes', noindex: true })
  const page = usePageNumber()
  const [params, setParams] = useSearchParams()
  const asked = params.get('statut')
  const status = isStatus(asked) ? asked : undefined
  const { data, error, refetch } = useQuery({
    queryKey: ['me', 'orders', { page, status }],
    queryFn: () => listOrders({ page, ...(status && { status }) }),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <div className="mb-gutter-xl flex flex-wrap items-center justify-between gap-gutter-md">
        <h1 className="font-headline text-headline-md text-primary-navy">Mes commandes</h1>
        <SelectField label="Filtrer par statut" hideLabel className="w-36 sm:w-auto" value={status ?? ''} onChange={({ target }) => setParams(target.value ? { statut: target.value } : {})}>
          <option value="">Statut : tous</option>
          {Object.entries(orderStatus).map(([value, { label }]) => <option key={value} value={value}>{label}</option>)}
        </SelectField>
      </div>
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        status ? (
          <Notice title="Aucune commande avec ce statut" />
        ) : (
          <Notice title="Aucune commande pour le moment">
            <p className="text-light-on-surface-variant">Une commande est créée quand vous acceptez un devis.</p>
            <Link to="/compte/devis" className={buttonClass('secondary')}>Voir mes devis</Link>
          </Notice>
        )
      ) : (
        <>
          <OrderList orders={data.rows} />
          <Pagination
            page={page}
            pages={Math.ceil(data.total / data.perPage)}
            link={(next) => `/compte/commandes?${new URLSearchParams({ ...(status && { statut: status }), page: String(next) })}`}
          />
        </>
      )}
    </>
  )
}
