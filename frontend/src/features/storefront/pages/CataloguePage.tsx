import { useId } from 'react'
import { Link } from 'react-router'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { ApiError } from '@/services/apiError'
import { cn } from '@/utils/cn'
import { LoadError, Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { Pagination } from '@/components/shared/Pagination'
import { CatalogFilterPanel } from '../components/CatalogFilterPanel'
import { ActiveFilters, MobileFilterBar } from '../components/CatalogToolbar'
import { ProductGrid, ProductGridSkeleton } from '../components/ProductGrid'
import { useCatalog, useCategories } from '../hooks/queries'
import { sorts, useCatalogFilters } from '../hooks/useCatalogFilters'

/** Remplit des lignes de 2, 3 ou 5 cartes. */
const PER_PAGE = 30

export function CataloguePage() {
  const filters = useCatalogFilters()
  const sortId = useId()
  const { search, category, page, sort } = filters.filters
  const { data: categories = [] } = useCategories()
  const { data, error, isPlaceholderData, refetch } = useCatalog({ ...filters.filters, per_page: PER_PAGE })

  const current = categories.find(({ slug }) => slug === category)
  const title = search ? `Résultats pour « ${search} »` : (current?.name ?? 'Catalogue')
  const pages = data ? Math.max(1, Math.ceil(data.total / PER_PAGE)) : 1
  const total = error ? undefined : data?.total
  const unknownCategory = error instanceof ApiError && error.status === 404

  usePageMeta({
    title,
    description: current?.description ?? 'Produits disponibles depuis la Chine : prix indicatifs, quantités minimales et prix de gros.',
    noindex: Boolean(search) || unknownCategory,
  })

  return (
    <PageContainer className="py-gutter-xl md:py-gutter-2xl">
      <h1 className="font-headline text-headline-md break-words text-primary-navy md:text-headline-lg">{title}</h1>
      <p className="mt-gutter-xs text-light-on-surface-variant">
        <span role="status" className="tabular-nums">{total !== undefined && `${total} produit${total > 1 ? 's' : ''}. `}</span>
        Prix indicatifs, transport international calculé séparément.
      </p>

      <MobileFilterBar filters={filters} categories={categories} total={total} />

      <div className="mt-gutter-lg grid gap-gutter-2xl lg:mt-gutter-xl lg:grid-cols-[220px_1fr]">
        <aside aria-label="Filtres" className="hidden lg:block">
          <CatalogFilterPanel filters={filters} categories={categories} />
        </aside>

        <div className="min-w-0">
          <div className={cn('mb-gutter-lg items-center justify-between gap-gutter-lg lg:flex', filters.activeCount > 0 ? 'flex' : 'hidden')}>
            <ActiveFilters filters={filters} categories={categories} />
            <div className="ml-auto hidden shrink-0 items-center gap-gutter-sm lg:flex">
              <label htmlFor={sortId} className="text-light-on-surface-variant">Trier par</label>
              <select
                id={sortId}
                value={sort}
                onChange={(event) => filters.apply({ tri: event.target.value })}
                className="min-h-9 rounded-full border border-border-subtle bg-pure-white px-gutter-md focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
              >
                {sorts.map(([value, label]) => (
                  <option key={value} value={value}>{label}</option>
                ))}
              </select>
            </div>
          </div>

          {unknownCategory ? (
            <Notice title="Cette catégorie n’existe plus">
              <Link to="/catalogue" className={buttonClass('secondary')}>Voir tout le catalogue</Link>
            </Notice>
          ) : error ? (
            <LoadError error={error} onRetry={refetch} />
          ) : !data ? (
            <ProductGridSkeleton count={15} className="xl:grid-cols-5" />
          ) : data.rows.length === 0 ? (
            <Notice title="Aucun produit trouvé">
              <p className="text-light-on-surface-variant">Élargissez votre recherche, ou décrivez-nous le produit voulu.</p>
              <div className="flex flex-wrap justify-center gap-gutter-md">
                <Link to="/catalogue" className={buttonClass('outline')}>Tout le catalogue</Link>
                <Link to="/grossistes" className={buttonClass('secondary')}>Décrire un produit</Link>
              </div>
            </Notice>
          ) : (
            <div className={cn('transition-opacity', isPlaceholderData && 'opacity-60')} aria-busy={isPlaceholderData}>
              <ProductGrid products={data.rows} className="xl:grid-cols-5" />
              <Pagination page={page} pages={pages} link={(next) => filters.link({ page: String(next) })} />
            </div>
          )}
        </div>
      </div>
    </PageContainer>
  )
}
