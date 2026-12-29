/** Les montants de l'API sont des chaînes (« 14.50 ») : on calcule en centimes entiers, jamais en décimal. */
export function toCents(amount: string): number {
  const [units = '0', decimals = ''] = amount.replace('-', '').split('.')
  const cents = Number(units) * 100 + Number(decimals.padEnd(2, '0').slice(0, 2))
  return amount.startsWith('-') ? -cents : cents
}

const usd = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const cdf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 })

export const formatUsd = (cents: number) => `${usd.format(cents / 100)}\u00a0$`

/** Montant dans sa propre devise : « 25,00 ¥ ». */
export function formatMoney(amount: string, currency: string | null): string {
  if (currency === 'CDF') return `${cdf.format(toCents(amount) / 100)}\u00a0FC`
  return currency === 'CNY' ? `${usd.format(toCents(amount) / 100)}\u00a0¥` : formatUsd(toCents(amount))
}

/** Équivalent d'affichage seulement : le montant réel est fixé au taux du jour du paiement. */
export const formatCdf = (cents: number, rate: number) => `${cdf.format((cents / 100) * rate)}\u00a0FC`
