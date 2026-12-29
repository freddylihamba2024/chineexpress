import { z } from 'zod'
import { createPersistentStore } from './persistentStore'

export const MAX_QUANTITY = 1_000_000
/** Limite de l'API pour une demande. */
export const MAX_LINES = 100

const quantity = z.number().int().min(1).max(MAX_QUANTITY)

const productLine = z.object({
  kind: z.literal('product'),
  id: z.string(),
  productId: z.number(),
  variantId: z.number().nullable(),
  slug: z.string(),
  name: z.string(),
  variantName: z.string().nullable(),
  imageUrl: z.string().nullable(),
  quantity,
})

/** Produit hors catalogue, décrit par le client. */
const customLine = z.object({
  kind: z.literal('custom'),
  id: z.string(),
  name: z.string(),
  referenceUrl: z.string().nullable(),
  note: z.string().nullable(),
  quantity,
})

const cartSchema = z.array(z.discriminatedUnion('kind', [productLine, customLine]))

export type ProductLine = z.infer<typeof productLine>
export type CustomLine = z.infer<typeof customLine>
export type CartLine = ProductLine | CustomLine

/** Aucun prix n'est enregistré : il est relu dans le catalogue à chaque affichage. */
const store = createPersistentStore<CartLine[]>('ce.cart', (raw) => {
  const result = cartSchema.safeParse(raw)
  return result.success ? result.data : []
})

export const useCart = store.use

export const getCart = store.get

export const clearCart = () => store.set([])

/** Renvoie false si le panier est plein. */
function add(line: CartLine): boolean {
  const lines = store.get()
  const existing = lines.find(({ id }) => id === line.id)

  if (existing) {
    setQuantity(line.id, existing.quantity + line.quantity)
    return true
  }
  if (lines.length >= MAX_LINES) return false

  store.set([...lines, line])
  return true
}

export const addProduct = (line: Omit<ProductLine, 'kind' | 'id'>) =>
  add({ ...line, kind: 'product', id: `${line.productId}-${line.variantId ?? 0}` })

export const addCustom = (line: Omit<CustomLine, 'kind' | 'id'>) =>
  add({ ...line, kind: 'custom', id: `libre-${Date.now()}-${Math.random().toString(36).slice(2, 8)}` })

export function setQuantity(id: string, next: number): void {
  const safe = Math.min(MAX_QUANTITY, Math.max(1, Math.trunc(next) || 1))
  store.set(store.get().map((line) => (line.id === id ? { ...line, quantity: safe } : line)))
}

export const removeLine = (id: string) => store.set(store.get().filter((line) => line.id !== id))
