import type { Row } from '@/components/workspace/formBody'
import { toCents } from '@/utils/money'

export interface Cost {
  /** Prix par pièce du fournisseur. */
  price: string
  currency: string
}

const amount = (value: string | undefined) => {
  const text = (value ?? '').replace(/\s/g, '').replace(',', '.')
  return /^\d+(\.\d{1,2})?$/.test(text) ? toCents(text) : 0
}

/** Totaux en centimes. Le transport n'en fait jamais partie ; le coût est null s'il manque un prix ou un taux. */
export function quoteTotals(values: Row, items: Row[], costs: Record<string, Cost>, yuanRate: number | null) {
  const merchandise = items.reduce((sum, row) => sum + amount(row.unit_price) * (Number(row.quantity) || 0), 0)
  const cost = items.reduce<number | null>((sum, row) => {
    const source = costs[row.supplier_quote_id ?? '']
    const rate = source?.currency === 'CNY' ? yuanRate : 1
    return sum === null || !source || !rate ? null : sum + Math.round((toCents(source.price) / rate) * (Number(row.quantity) || 0))
  }, 0)

  return { merchandise, total: merchandise + amount(values.service_fee) + amount(values.other_fees), cost: items.length > 0 ? cost : null }
}
