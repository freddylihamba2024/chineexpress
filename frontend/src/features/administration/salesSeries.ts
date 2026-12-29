import { toCents } from '@/utils/money'
import type { SalesPoint, SalesReport } from './types'

export interface Bar {
  period: string
  cents: number
  payments: number
}

/** Une barre par jour, ou par mois au-delà de 92 jours : une période sans paiement reste visible, à zéro. */
export function salesBars({ from, to, series }: Pick<SalesReport, 'from' | 'to' | 'series'>): Bar[] {
  const known = new Map<string, SalesPoint>(series.map((point) => [point.period, point]))
  const end = new Date(`${to}T00:00:00Z`)
  const date = new Date(`${from}T00:00:00Z`)
  const monthly = (end.getTime() - date.getTime()) / 86_400_000 + 1 > 92
  if (monthly) date.setUTCDate(1)

  const bars: Bar[] = []
  while (date <= end) {
    const period = date.toISOString().slice(0, monthly ? 7 : 10)
    const point = known.get(period)
    bars.push({ period, cents: point ? toCents(point.amount) : 0, payments: point?.payments ?? 0 })
    if (monthly) date.setUTCMonth(date.getUTCMonth() + 1)
    else date.setUTCDate(date.getUTCDate() + 1)
  }
  return bars
}

/** Graduation haute : 1, 2, 2,5 ou 5 fois une puissance de dix. */
export function niceMax(value: number): number {
  if (value <= 0) return 100
  const power = 10 ** Math.floor(Math.log10(value))
  return power * ([1, 2, 2.5, 5, 10].find((step) => step * power >= value) ?? 10)
}
