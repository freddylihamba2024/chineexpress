import type { PrivateFile } from '@/types/api'
import type { PaymentRow } from '.'

export interface StaffPaymentRow extends PaymentRow {
  customer_id: number
  customer_name: string
  exchange_rate: string | null
  verified_at: string | null
  verified_by: string | null
  /** Null si le client l'a déclaré lui-même. */
  recorded_by: string | null
  recorded_by_id: number | null
}

export interface Refund {
  id: number
  payment_id: number
  payment_number: string
  order_id: number
  order_number: string
  amount: string
  currency_code: string
  reason: string
  status: string
  external_reference: string | null
  requested_by: string
  requested_by_id: number
  processed_by: string | null
  created_at: string
}

export interface StaffPayment extends StaffPaymentRow {
  files: PrivateFile[]
  refunds: Refund[]
}
