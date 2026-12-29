import type { PrivateFile } from '@/types/api'
import type { PaymentRow } from '.'

export interface StaffPaymentRow extends PaymentRow {
  customer_id: number
  customer_name: string
  exchange_rate: string | null
  verified_at: string | null
  verified_by: string | null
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
  processed_by: string | null
  created_at: string
}

export interface StaffPayment extends StaffPaymentRow {
  files: PrivateFile[]
  refunds: Refund[]
}
