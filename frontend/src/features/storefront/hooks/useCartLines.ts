import { useQueries, useQuery } from '@tanstack/react-query'
import { ApiError } from '@/services/apiError'
import { orderMinimumQuery } from '@/services/reference'
import { useCart, type CartLine, type ProductLine } from '@/store/cart'
import { toCents } from '@/utils/money'
import { unitCents } from '../pricing'
import { productQuery } from './queries'

/**
 * - ready : prix à jour (null : sur devis)
 * - gone : retiré du catalogue
 * - error : prix non relu, par exemple hors connexion
 */
export type LineState =
  | { status: 'loading' | 'gone' | 'error' | 'custom' }
  | { status: 'ready'; minimum: number; unit: number | null }

export interface PricedLine {
  line: CartLine
  state: LineState
}

/** Panier complété avec les prix et quantités minimales actuels du catalogue. */
export function useCartLines() {
  const cart = useCart()
  const slugs = [...new Set(cart.filter((line): line is ProductLine => line.kind === 'product').map(({ slug }) => slug))]
  const { data: rule } = useQuery(orderMinimumQuery)
  const queries = useQueries({ queries: slugs.map(productQuery) })

  const lines = cart.map((line): PricedLine => {
    if (line.kind === 'custom') return { line, state: { status: 'custom' } }

    const query = queries[slugs.indexOf(line.slug)]
    if (query?.error instanceof ApiError && query.error.status === 404) return { line, state: { status: 'gone' } }
    if (!query?.data) return { line, state: { status: query?.isError ? 'error' : 'loading' } }
    if (line.variantId === null) return { line, state: { status: 'ready', minimum: 1, unit: null } }

    const variant = query.data.variants.find(({ id }) => id === line.variantId)
    if (!variant) return { line, state: { status: 'gone' } }

    return {
      line,
      state: { status: 'ready', minimum: variant.minimum_order_quantity, unit: unitCents(variant, line.quantity) },
    }
  })

  const subtotal = lines.reduce((sum, { line, state }) => sum + (state.status === 'ready' ? (state.unit ?? 0) * line.quantity : 0), 0)
  const isPartial = lines.some(({ state }) => state.status !== 'ready' || state.unit === null)
  const orderMinimum = rule ? toCents(rule.amount) : 0

  return {
    lines,
    subtotal,
    /** Au moins un article n'est pas compté dans le sous-total. */
    isPartial,
    /** Marchandise minimum par commande, en centimes ; 0 : aucune règle. */
    orderMinimum,
    /** Ce qui manque pour l'atteindre. Un article sans prix lève la règle : l'équipe vérifie dans le devis. */
    missing: isPartial ? 0 : Math.max(0, orderMinimum - subtotal),
    isLoading: lines.some(({ state }) => state.status === 'loading'),
    /** Articles à corriger avant l'envoi : l'API les refuserait. */
    hasProblem: lines.some(({ line, state }) => state.status === 'gone' || (state.status === 'ready' && line.quantity < state.minimum)),
  }
}
