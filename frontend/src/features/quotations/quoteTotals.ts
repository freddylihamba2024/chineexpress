import type { Row } from '@/components/workspace/formBody'
import { formatUsd, toCents } from '@/utils/money'

export interface Cost {
  /** Prix par pièce du fournisseur. */
  price: string
  currency: string
}

const amount = (value: string | undefined) => {
  const text = (value ?? '').replace(/\s/g, '').replace(',', '.')
  return /^\d+(\.\d{1,2})?$/.test(text) ? toCents(text) : 0
}

/** Prix de départ d'un article, avant toute modification par l'équipe. */
export interface Reference {
  price: string
  /** Quantité demandée par le client. */
  quantity: number
  /** Vrai : vu par le client. Faux : prix actuel du catalogue, pour une ancienne demande. */
  shown: boolean
}

/** Écart en centimes par pièce avec le prix de départ ; null sans prix saisi. Positif : le devis est plus cher. */
export function priceGap(price: string | undefined, reference: Reference): number | null {
  const cents = amount(price)
  return cents === 0 ? null : cents - toCents(reference.price)
}

/** Marchandise estimée au panier, en centimes ; null si le client n'a vu aucun prix. */
export function shownTotal(references: Record<string, Reference>): number | null {
  const seen = Object.values(references).filter(({ shown }) => shown)
  return seen.length === 0 ? null : seen.reduce((sum, { price, quantity }) => sum + toCents(price) * quantity, 0)
}

export interface FeeRule {
  percent: string
  /** En USD. */
  minimum: string
}

/** Frais de service prévus, en centimes. L'API refait le calcul. */
export const expectedFee = (merchandise: number, rule: FeeRule) => Math.max(Math.round((merchandise * Number(rule.percent)) / 100), toCents(rule.minimum))

/** « 8 %, au moins 10,00 $ » ; null si aucune règle n'est fixée. */
export function describeRule({ percent, minimum }: FeeRule): string | null {
  const parts = [Number(percent) > 0 && `${Number(percent).toLocaleString('fr-FR')} % de la marchandise`, toCents(minimum) > 0 && `au moins ${formatUsd(toCents(minimum))}`].filter(Boolean)
  return parts.length === 0 ? null : parts.join(', ')
}

/** Totaux en centimes. Le transport n'en fait jamais partie ; le coût est null s'il manque un prix ou un taux. */
export function quoteTotals(values: Row, items: Row[], costs: Record<string, Cost>, yuanRate: number | null, rule: FeeRule = { percent: '0', minimum: '0' }) {
  const merchandise = items.reduce((sum, row) => sum + amount(row.unit_price) * (Number(row.quantity) || 0), 0)
  const cost = items.reduce<number | null>((sum, row) => {
    const source = costs[row.supplier_quote_id ?? '']
    const rate = source?.currency === 'CNY' ? yuanRate : 1
    return sum === null || !source || !rate ? null : sum + Math.round((toCents(source.price) / rate) * (Number(row.quantity) || 0))
  }, 0)

  const expected = expectedFee(merchandise, rule)
  // Champ vide : la règle s'applique. « 0 » est un choix.
  const fee = (values.service_fee ?? '').trim() === '' ? expected : amount(values.service_fee)

  return { merchandise, fee, expected, total: merchandise + fee + amount(values.other_fees), cost: items.length > 0 ? cost : null }
}
