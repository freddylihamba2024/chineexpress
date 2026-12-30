interface Variant {
  id: number
  name: string
  attributes: Record<string, string> | null
  image_id: number | null
}

export interface OptionGroup {
  name: string
  values: string[]
}

export interface VariantOptions {
  groups: OptionGroup[]
  /** Valeurs de chaque variante, dans l'ordre des groupes. */
  rows: Map<number, string[]>
}

/** Les variantes importées se nomment « Noir / M » (voir products/review.ts). */
const SEPARATOR = ' / '

const SIZE = /^(\d{0,2}X{0,4}[SL]|M|\d{2}([.,]5)?|taille unique)$/i
const COLOR = /^(noir|blanc|gris|rouge|bleu|vert|jaune|orange|rose|violet|marron|beige|kaki|dor[ée]|argent|marine|bordeaux|turquoise|multicolore)/i

/** L'import ne garde pas le nom des options : il est déduit des valeurs. */
function guessName(values: string[], index: number, count: number): string {
  if (values.every((value) => SIZE.test(value))) return 'Taille'
  if (values.every((value) => COLOR.test(value))) return 'Couleur'
  return count === 1 ? 'Modèle' : `Option ${index + 1}`
}

/** Sépare les variantes en options (couleur, taille…), ou garde une seule liste si leurs noms ne s'y prêtent pas. */
export function variantOptions(variants: Variant[]): VariantOptions {
  const keys = Object.keys(variants[0]?.attributes ?? {})
  const fromAttributes = variants.map(({ attributes }) => keys.map((key) => attributes?.[key] ?? ''))
  const fromNames = variants.map(({ name }) => name.split(SEPARATOR).map((part) => part.trim()))

  // Chaque variante doit rester accessible : mêmes options partout, et aucune combinaison en double.
  const usable = (rows: string[][]) =>
    rows.every((row) => row.length > 0 && row.length === rows[0]?.length && row.every(Boolean)) && new Set(rows.map((row) => JSON.stringify(row))).size === rows.length

  const named = usable(fromAttributes)
  const rows = named ? fromAttributes : usable(fromNames) ? fromNames : variants.map(({ name }) => [name])
  const count = rows[0]?.length ?? 0

  return {
    groups: Array.from({ length: count }, (_, index) => {
      const values = [...new Set(rows.map((row) => row[index] ?? ''))]
      return { name: (named && keys[index]) || guessName(values, index, count), values }
    }),
    rows: new Map(variants.map(({ id }, index) => [id, rows[index] ?? []])),
  }
}

/**
 * Variante obtenue en choisissant cette valeur. Les options précédentes sont gardées ;
 * les suivantes aussi, si la combinaison existe. Null : combinaison absente.
 */
export function variantFor<T extends Variant>(variants: T[], { rows }: VariantOptions, current: T, index: number, value: string): T | null {
  const chosen = rows.get(current.id) ?? []
  const candidates = variants.filter(({ id }) => {
    const row = rows.get(id) ?? []
    return row[index] === value && row.slice(0, index).every((part, position) => part === chosen[position])
  })
  const kept = (variant: T) => (rows.get(variant.id) ?? []).filter((part, position) => part === chosen[position]).length

  return candidates.reduce<T | null>((best, variant) => (best === null || kept(variant) > kept(best) ? variant : best), null)
}

/** Option que les photos distinguent : la couleur, sinon la première qui n'est pas la taille. */
export function photoGroup({ groups }: VariantOptions): number {
  const color = groups.findIndex(({ name }) => /couleur|color/i.test(name))
  return color >= 0 ? color : Math.max(0, groups.findIndex(({ name }) => name !== 'Taille'))
}

/** Variantes qui ont cette valeur. */
export const variantsWith = <T extends Variant>(variants: T[], { rows }: VariantOptions, index: number, value: string): T[] =>
  variants.filter(({ id }) => rows.get(id)?.[index] === value)

/** Photo commune à ces variantes, ou null si elles n'en ont pas ou en ont plusieurs. */
export function sharedImage(variants: Variant[]): number | null {
  const first = variants[0]?.image_id ?? null
  return variants.every(({ image_id }) => image_id === first) ? first : null
}
