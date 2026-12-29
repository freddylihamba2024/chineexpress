import { Check } from 'lucide-react'
import { useId, type ReactNode } from 'react'
import { Link } from 'react-router'
import { Button } from '@/components/ui/Button'
import { cn } from '@/utils/cn'
import { amount, quantityLabel, type CatalogFilters } from '../hooks/useCatalogFilters'
import type { Category } from '../types'

const quantities = ['1', '5', '10', '50', '100']

const groupTitle = 'mb-gutter-sm font-title text-title-md text-dark-text'
const focusRing = 'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none'

function Categories({ categories, parent, filters }: { categories: Category[]; parent: number | null; filters: CatalogFilters }) {
  const selected = categories.find(({ slug }) => slug === filters.filters.category)

  return (
    <ul className={cn(parent !== null && 'pl-gutter-lg')}>
      {categories
        .filter(({ parent_id }) => parent_id === parent)
        .map(({ id, name, slug }) => {
          const active = selected?.id === id
          const hasChildren = categories.some(({ parent_id }) => parent_id === id)

          return (
            <li key={id}>
              <Link
                // Un second clic retire la catégorie.
                to={filters.link({ categorie: active ? null : slug })}
                preventScrollReset
                aria-current={active ? 'true' : undefined}
                className={cn(
                  'flex min-h-11 items-center justify-between gap-gutter-sm rounded hover:text-express-orange-text lg:min-h-8',
                  focusRing,
                  active && 'font-semibold text-express-orange-text',
                )}
              >
                {name}
                {active && <Check className="size-4 shrink-0" aria-hidden="true" />}
              </Link>
              {/* Les sous-catégories n'apparaissent que dans la branche choisie. */}
              {hasChildren && (active || selected?.parent_id === id) && <Categories categories={categories} parent={id} filters={filters} />}
            </li>
          )
        })}
    </ul>
  )
}

function Quantity({ name, label, checked, onSelect, children }: { name: string; label: string; checked: boolean; onSelect: () => void; children: ReactNode }) {
  return (
    <label className="flex min-h-11 cursor-pointer items-center rounded-full border border-border-subtle bg-pure-white px-gutter-lg hover:border-dark-text has-checked:border-express-orange-text has-checked:bg-express-orange-container has-checked:text-on-express-orange-container has-focus-visible:ring-2 has-focus-visible:ring-primary-navy lg:min-h-8 lg:px-gutter-md">
      <input type="radio" name={name} aria-label={label} checked={checked} onChange={onSelect} className="sr-only" />
      {children}
    </label>
  )
}

/** Chaque choix met à jour les résultats aussitôt ; le prix attend « OK » ou la fermeture du panneau. */
export function CatalogFilterPanel({ filters, categories }: { filters: CatalogFilters; categories: Category[] }) {
  const { price_min, price_max, moq_max, wholesale } = filters.filters
  const radioName = useId()
  const priceInput = cn('min-h-11 w-full min-w-0 rounded border border-border-subtle bg-pure-white px-gutter-md text-body-lg lg:min-h-9 lg:text-body-md', focusRing)

  return (
    <div className="divide-y divide-border-subtle *:py-gutter-lg *:first:pt-0 *:last:pb-0">
      <label className="flex min-h-11 cursor-pointer items-center gap-gutter-md lg:min-h-0">
        <input
          type="checkbox"
          checked={wholesale === 1}
          onChange={(event) => filters.apply({ gros: event.target.checked ? '1' : null })}
          className="size-5 accent-express-orange-text lg:size-4"
        />
        Prix de gros disponible
      </label>

      {categories.length > 0 && (
        <nav aria-label="Filtrer par catégorie">
          <h3 className={groupTitle}>Catégories</h3>
          <Categories categories={categories} parent={null} filters={filters} />
        </nav>
      )}

      <form
        key={`${price_min}-${price_max}`}
        onSubmit={(event) => {
          event.preventDefault()
          const data = new FormData(event.currentTarget)
          const read = (name: string) => {
            const value = String(data.get(name)).trim().replace(',', '.')
            return amount.test(value) ? value : null
          }
          const [min, max] = [read('min'), read('max')]
          const reversed = min !== null && max !== null && Number(min) > Number(max)
          const [low, high] = reversed ? [max, min] : [min, max]
          if (low !== (price_min ?? null) || high !== (price_max ?? null)) filters.apply({ prix_min: low, prix_max: high })
        }}
      >
        <fieldset>
          <legend className={groupTitle}>Prix (USD)</legend>
          <div className="flex items-center gap-gutter-sm">
            <input name="min" inputMode="decimal" autoComplete="off" aria-label="Prix minimum en USD" placeholder="Min." defaultValue={price_min} className={priceInput} />
            <span aria-hidden="true">–</span>
            <input name="max" inputMode="decimal" autoComplete="off" aria-label="Prix maximum en USD" placeholder="Max." defaultValue={price_max} className={priceInput} />
            <Button type="submit" variant="outline" className="min-h-11 rounded-full lg:min-h-9">OK</Button>
          </div>
        </fieldset>
      </form>

      {/* Le <div> porte la marge : un <fieldset> place sa légende par-dessus. */}
      <div>
        <fieldset>
          <legend className={groupTitle}>Quantité que vous cherchez</legend>
          <div className="flex flex-wrap gap-gutter-sm">
            <Quantity name={radioName} label="Toutes" checked={!moq_max} onSelect={() => filters.apply({ minimum: null })}>Toutes</Quantity>
            {(moq_max && !quantities.includes(moq_max) ? [...quantities, moq_max] : quantities).map((quantity) => (
              <Quantity key={quantity} name={radioName} label={quantityLabel(quantity)} checked={moq_max === quantity} onSelect={() => filters.apply({ minimum: quantity })}>
                {quantity === '1' ? 'À l’unité' : `≤ ${quantity}`}
              </Quantity>
            ))}
          </div>
        </fieldset>
      </div>
    </div>
  )
}
