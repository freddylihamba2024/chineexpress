import type { PrivateFile } from '@/types/api'

export interface PartnerPurchaseRow {
  id: number
  purchase_order_number: string
  inquiry_number: string | null
  supplier_name: string
  first_item: string | null
  step: string
  currency_code: string
  total_amount: string
  supplier_order_reference: string | null
  expected_ready_at: string | null
  created_at: string
}

export interface PurchaseRow extends PartnerPurchaseRow {
  order_id: number
  order_number: string
  supplier_id: number
  status: string
  disbursed_amount: string
  partner_id: number | null
  partner_name: string | null
}

export interface PurchaseContent {
  merchandise_total: string
  supplier_shipping_cost: string
  items: { id: number; order_item_id: number | null; image_url: string | null; description: string; specifications: Record<string, string> | null; quantity: number; unit_cost: string; line_total: string }[]
  /** Étapes du partenaire, et statuts de l'équipe. */
  history: { status: string; note: string | null; changed_at: string; changed_by?: string | null }[]
  files: PrivateFile[]
}

export type PartnerPurchase = PartnerPurchaseRow & PurchaseContent

export interface Disbursement {
  id: number
  amount: string
  currency_code: string
  payment_method: string | null
  recipient_reference: string | null
  transaction_reference: string | null
  status: string
  paid_at: string | null
  recorded_by: string | null
  created_at: string
  files: PrivateFile[]
}

export interface Purchase extends PurchaseRow, PurchaseContent {
  ordered_at: string | null
  received_at: string | null
  disbursements: Disbursement[]
}

export interface PartnerDashboard {
  inquiries_in_progress: number
  inquiries_without_quote: number
  purchases_in_progress: number
  purchases_with_issue: number
  purchases_ready: number
  purchases_late: number
}
