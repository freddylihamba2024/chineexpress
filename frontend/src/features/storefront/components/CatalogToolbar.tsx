import { ChevronDown, SlidersHorizontal, X } from 'lucide-react'
import { useRef, useState } from 'react'
import { Link } from 'react-router'
import { Button } from '@/components/ui/Button'
import { Sheet } from '@/components/ui/Sheet'
import { cn } from '@/utils/cn'
import { formatUsd, toCents } from '@/utils/money'
import { noFilters, quantityLabel, sorts, type CatalogFilters } from '../hooks/useCatalogFilters'
import type { Category } from '../types'
import { CatalogFilterPanel } from './CatalogFilterPanel'

const pill = (active = false) =>
  cn(
    'flex min-h-11 shrink-0 items-center gap-gutter-xs rounded-full border border-border-subtle bg-pure-white px-gutter-lg whitespace-nowrap',
    'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset',
    active && 'border-express-orange-text bg-express-orange-container text-on-express-orange-container',
  )

interface CatalogToolbarProps {
  filters: CatalogFilters
  categories: Category[]
  /** Absent pendant le chargement. */
  total: number | undefined
}

/** Mobile et tablette : barre de filtres qui reste en haut de l'écran pendant le défilement. */
export function MobileFilterBar({ filters, categories, total }: CatalogToolbarProps) {
  const [open, setOpen] = useState<'sort' | 'filters' | null>(null)
  const panel = useRef<HTMLDivElement>(null)
  const { sort, wholesale, moq_max } = filters.filters
  const close = () => setOpen(null)

  return (
    <div className="-mx-page-margin-mobile border-b border-border-subtle bg-light-surface max-md:sticky max-md:top-0 max-md:z-30 md:mx-0 lg:hidden">
      <div className="flex gap-gutter-sm overflow-x-auto px-page-margin-mobile py-gutter-sm [scrollbar-width:none] md:px-0">
        <button type="button" aria-haspopup="dialog" onClick={() => setOpen('filters')} className={pill(filters.activeCount > 0)}>
          <SlidersHorizontal className="size-4" aria-hidden="true" />
          Filtres{filters.activeCount > 0 && ` (${filters.activeCount})`}
        </button>
        <button type="button" aria-haspopup="dialog" onClick={() => setOpen('sort')} className={pill(sort !== 'newest')}>
          <span className="sr-only">Trier par : </span>
          {sorts.find(([value]) => value === sort)?.[1]}
          <ChevronDown className="size-4" aria-hidden="true" />
        </button>
        <button type="button" aria-pressed={wholesale === 1} onClick={() => filters.apply({ gros: wholesale ? null : '1' })} className={pill(wholesale === 1)}>
          Prix de gros
        </button>
        <button type="button" aria-pressed={moq_max === '1'} onClick={() => filters.apply({ minimum: moq_max === '1' ? null : '1' })} className={pill(moq_max === '1')}>
          À l’unité
        </button>
      </div>

      {open === 'sort' && (
        <Sheet title="Trier par" onClose={close}>
          <fieldset>
            <legend className="sr-only">Trier par</legend>
            {sorts.map(([value, label]) => (
              <label key={value} className="flex min-h-12 cursor-pointer items-center justify-between gap-gutter-md has-checked:font-semibold has-checked:text-express-orange-text">
                {label}
                <input
                  type="radio"
                  name="tri"
                  checked={sort === value}
                  onChange={() => filters.apply({ tri: value })}
                  // Le clic suffit à fermer ; au clavier, les flèches laissent parcourir la liste.
                  onClick={(event) => event.detail > 0 && close()}
                  className="size-5 accent-express-orange-text"
                />
              </label>
            ))}
          </fieldset>
        </Sheet>
      )}

      {open === 'filters' && (
        <Sheet
          title="Filtres"
          onClose={close}
          footer={
            <>
              <Button variant="outline" className="min-h-11 flex-1 rounded-full" disabled={filters.activeCount === 0} onClick={() => filters.apply(noFilters)}>
                Tout effacer
              </Button>
              <Button
                className="min-h-11 flex-1 rounded-full"
                onClick={() => {
                  // Un prix saisi sans toucher « OK » compte aussi.
                  panel.current?.querySelector('form')?.requestSubmit()
                  close()
                }}
              >
                {total === undefined ? 'Voir les produits' : total === 0 ? 'Aucun produit' : `Voir ${total} produit${total > 1 ? 's' : ''}`}
              </Button>
            </>
          }
        >
          <div ref={panel}>
            <CatalogFilterPanel filters={filters} categories={categories} />
          </div>
        </Sheet>
      )}
    </div>
  )
}

/** Filtres en cours, chacun retiré d'un clic. */
export function ActiveFilters({ filters, categories }: Omit<CatalogToolbarProps, 'total'>) {
  const { category, price_min, price_max, moq_max, wholesale } = filters.filters
  if (filters.activeCount === 0) return null

  const usd = (value: string) => formatUsd(toCents(value))
  const chips = [
    category && { label: categories.find(({ slug }) => slug === category)?.name ?? category, params: ['categorie'] },
    (price_min ?? price_max) && {
      label: price_min && price_max ? `${usd(price_min)} – ${usd(price_max)}` : price_min ? `Dès ${usd(price_min)}` : `Jusqu’à ${usd(price_max!)}`,
      params: ['prix_min', 'prix_max'],
    },
    moq_max && { label: quantityLabel(moq_max), params: ['minimum'] },
    wholesale && { label: 'Prix de gros', params: ['gros'] },
  ].filter((chip) => typeof chip === 'object')

  return (
    <ul aria-label="Filtres actifs" className="flex flex-wrap items-center gap-gutter-sm">
      {chips.map(({ label, params }) => (
        <li key={label}>
          <Link
            to={filters.link(Object.fromEntries(params.map((name) => [name, null])))}
            preventScrollReset
            className="flex min-h-11 items-center gap-gutter-xs rounded-full bg-pure-white px-gutter-md hover:text-express-orange-text focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none lg:min-h-8"
          >
            <span className="sr-only">Retirer le filtre </span>
            {label}
            <X className="size-4" aria-hidden="true" />
          </Link>
        </li>
      ))}
      <li>
        <Link to={filters.link(noFilters)} preventScrollReset className="flex min-h-11 items-center px-gutter-sm text-express-orange-text underline focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none lg:min-h-8">
          Tout effacer
        </Link>
      </li>
    </ul>
  )
}
