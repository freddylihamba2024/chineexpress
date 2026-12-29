import type { PaymentRow, PaymentState } from './types'
import { formatCdf, formatUsd, toCents } from '@/utils/money'

export const paymentStatus: Record<PaymentState, { label: string; tone: 'success' | 'warning' | 'error' | 'neutral'; text: string }> = {
  initiated: { label: 'Commencé', tone: 'neutral', text: 'Ce paiement n’est pas terminé.' },
  pending: { label: 'En vérification', tone: 'warning', text: 'Notre équipe vérifie ce paiement.' },
  successful: { label: 'Validé', tone: 'success', text: 'Nous avons bien reçu ce paiement.' },
  failed: { label: 'Rejeté', tone: 'error', text: 'Nous n’avons pas pu confirmer ce paiement.' },
  cancelled: { label: 'Retiré', tone: 'neutral', text: 'Vous avez retiré ce paiement.' },
  refunded: { label: 'Remboursé', tone: 'neutral', text: 'Ce paiement vous a été remboursé.' },
}

export const purposeLabel = { merchandise: 'Marchandise et frais', shipping: 'Transport international' }

export const formatAmount = ({ amount, currency_code }: Pick<PaymentRow, 'amount' | 'currency_code'>) =>
  currency_code === 'CDF' ? formatCdf(toCents(amount), 1) : formatUsd(toCents(amount))
