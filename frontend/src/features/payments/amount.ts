import type { Purpose } from '@/constants/orderStatus'
import type { Currency, PaymentRow } from './types'
import { toCents } from '@/utils/money'

/** Centimes de dollar déjà déclarés pour cet objet, en attente de vérification. */
export const pendingCents = (payments: PaymentRow[], purpose: Purpose) =>
  payments.filter((payment) => payment.purpose === purpose).reduce((sum, payment) => sum + toCents(payment.order_currency_amount ?? '0'), 0)

/** Montant proposé dans le champ. En francs, arrondi à l'unité inférieure pour ne jamais dépasser le reste à payer. */
export const suggestedAmount = (cents: number, currency: Currency, rate: number | null) =>
  currency === 'CDF' && rate ? String(Math.floor((cents * rate) / 100)) : (cents / 100).toFixed(2).replace('.', ',')

/** « 1 368 000,50 » devient « 1368000.50 ». */
export const cleanAmount = (text: string) => text.replace(/\s/g, '').replace(',', '.')
