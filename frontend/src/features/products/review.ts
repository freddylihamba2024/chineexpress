import { toCents } from '@/utils/money'
import type { CapturedPage, Pricing, SourceTier } from './types'

/** Limite de l'API. */
export const MAX_PHOTOS = 12

const MAX_VARIANTS = 50

/** « 4,95 » → « 4.95 ». */
export const cleanNumber = (value: string) => value.replace(/\s/g, '').replace(',', '.')

/** Même règle que l'API : un montant positif, deux décimales au plus. */
export const isPrice = (value: string) => /^(?=.*[1-9])\d{1,10}(\.\d{1,2})?$/.test(value)

/** Prix du fournisseur, tel que lu sur sa page. */
export const sourcePrice = (tier: SourceTier | undefined) => (tier ? `${String(tier.price).replace('.', ',')} ${tier.currency ?? '(devise inconnue)'}` : 'Prix non trouvé')

export interface VariantDraft {
  name: string
  /** Photo du fournisseur pour cette variante ; vide si aucune. */
  image_url: string
}

/** Une variante par combinaison : « Noir / M », avec la photo de sa couleur. Au-delà de 50, la première option seulement. */
export function variantDrafts(options: CapturedPage['options'] = []): VariantDraft[] {
  const groups = new Map<string, VariantDraft[]>()
  options.forEach(({ name, value, image_url }) => groups.set(name, [...(groups.get(name) ?? []), { name: value, image_url: image_url ?? '' }]))
  const lists = [...groups.values()]
  const combine = (parts: VariantDraft[][]) =>
    parts.reduce<VariantDraft[]>(
      (drafts, values) => (drafts.length === 0 ? values : drafts.flatMap((draft) => values.map((value) => ({ name: `${draft.name} / ${value.name}`, image_url: draft.image_url || value.image_url })))),
      [],
    )
  const count = lists.reduce((total, values) => total * values.length, 1)
  return combine(count > MAX_VARIANTS ? lists.slice(0, 1) : lists).slice(0, MAX_VARIANTS)
}

/** Photos du produit, puis celles des variantes, sans doublon. */
export const photosOf = ({ images = [], options = [] }: CapturedPage): string[] => [
  ...new Set([...images.map(({ url }) => url), ...options.flatMap(({ image_url }) => image_url ?? [])]),
]

/** Photos proposées au départ : jusqu'à 8 photos du produit, puis celles des variantes, dans la limite de l'API. */
export function defaultPhotos({ images = [], options = [] }: CapturedPage): string[] {
  const variants = new Set(options.flatMap(({ image_url }) => image_url || []))
  const product = images.map(({ url }) => url).slice(0, Math.max(1, Math.min(8, MAX_PHOTOS - variants.size)))
  return [...new Set([...product, ...variants])].slice(0, MAX_PHOTOS)
}

/** Variantes à envoyer : la photo n'est gardée que si elle est choisie. */
export const variantsToSend = (drafts: VariantDraft[], photos: string[]) =>
  drafts.map(({ name, image_url }) => ({ name, ...(photos.includes(image_url) && { image_url }) }))

/** Lignes de prix acceptées par le catalogue : la quantité augmente et le prix baisse à chaque ligne. */
export function priceRows({ tiers }: Pricing, minimum: number | null | undefined): { min_quantity: string; unit_price: string }[] {
  const rows: { min_quantity: number; unit_price: string }[] = []

  for (const { min_quantity, unit_price } of tiers) {
    const last = rows.at(-1)
    if (unit_price !== null && (!last || (min_quantity > last.min_quantity && toCents(unit_price) < toCents(last.unit_price)))) rows.push({ min_quantity, unit_price })
  }

  if (rows.length === 0) return [{ min_quantity: String(tiers[0]?.min_quantity ?? minimum ?? 1), unit_price: '' }]
  return rows.map((row) => ({ ...row, min_quantity: String(row.min_quantity) }))
}

/** Coût en USD pour cette quantité, d'après le palier du fournisseur. */
export function costFor({ tiers }: Pricing, quantity: string): string | null {
  return (tiers.filter(({ min_quantity }) => min_quantity <= Number(quantity)).at(-1) ?? tiers[0])?.cost_usd ?? null
}
