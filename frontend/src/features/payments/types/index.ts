import type { Purpose } from '@/constants/orderStatus'
import type { PrivateFile } from '@/types/api'

export type PaymentState = 'initiated' | 'pending' | 'successful' | 'failed' | 'cancelled' | 'refunded'

export type Currency = 'USD' | 'CDF'

export interface PaymentRow {
  id: number
  payment_number: string
  order_id: number
  order_number: string
  purpose: Purpose
  status: PaymentState
  method: string
  amount: string
  currency_code: Currency
  /** Valeur en USD au taux de la date du paiement. */
  order_currency_amount: string | null
  refunded_amount: string
  transaction_reference: string | null
  paid_at: string | null
  rejection_reason: string | null
  created_at: string
}

export interface Payment extends PaymentRow {
  files: PrivateFile[]
}

export interface PaymentInstruction {
  /** Code du moyen de paiement. */
  payment_method: string
  label: string
  details: string
}

export interface PaymentInput {
  purpose: Purpose
  payment_method_id: string
  amount: string
  currency_code: Currency
  transaction_reference: string
  paid_at: string
}
