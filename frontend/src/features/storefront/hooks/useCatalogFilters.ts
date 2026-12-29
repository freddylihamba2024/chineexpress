import { useSearchParams } from 'react-router'

export const sorts = [
  ['newest', 'Nouveautés'],
  ['price_asc', 'Prix croissant'],
  ['price_desc', 'Prix décroissant'],
  ['moq_asc', 'Petites quantités d’abord'],
  ['name', 'Nom'],
] as const

export const amount = /^\d{1,14}(\.\d{1,2})?$/

export const quantityLabel = (quantity: string) => (quantity === '1' ? 'À l’unité' : `Jusqu’à ${quantity} pièces`)

/** Une adresse modifiée à la main ne doit pas provoquer d'erreur : la valeur est ignorée. */
export function useCatalogFilters() {
  const [params, setParams] = useSearchParams()
  const text = (name: string) => params.get(name)?.trim() || undefined
  const matching = (name: string, pattern: RegExp) => {
    const value = text(name)
    return value && pattern.test(value) ? value : undefined
  }

  const filters = {
    search: text('q'),
    category: text('categorie'),
    price_min: matching('prix_min', amount),
    price_max: matching('prix_max', amount),
    moq_max: matching('minimum', /^[1-9]\d{0,6}$/),
    wholesale: params.get('gros') === '1' ? (1 as const) : undefined,
    sort: sorts.find(([value]) => value === params.get('tri'))?.[0] ?? 'newest',
    page: Number(matching('page', /^[1-9]\d{0,5}$/) ?? 1),
  }

  /** Nouvelle adresse avec ces changements. Changer un filtre ramène à la première page. */
  function next(changes: Record<string, string | null>): string {
    const updated = new URLSearchParams(params)
    updated.delete('page')
    for (const [name, value] of Object.entries(changes)) {
      if (value) updated.set(name, value)
      else updated.delete(name)
    }
    return updated.toString()
  }

  const { category, price_min, price_max, moq_max, wholesale } = filters

  return {
    filters,
    /** Le prix compte pour un seul filtre. */
    activeCount: [category, price_min ?? price_max, moq_max, wholesale].filter(Boolean).length,
    link: (changes: Record<string, string | null>) => `/catalogue?${next(changes)}`,
    apply: (changes: Record<string, string | null>) => setParams(next(changes), { preventScrollReset: true }),
  }
}

export type CatalogFilters = ReturnType<typeof useCatalogFilters>

/** Retire les filtres, mais garde la recherche et le tri. */
export const noFilters = { categorie: null, prix_min: null, prix_max: null, minimum: null, gros: null }
