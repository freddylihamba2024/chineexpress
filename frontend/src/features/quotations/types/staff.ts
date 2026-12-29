import type { Address } from '@/types/address'
import type { PrivateFile } from '@/types/api'

export interface SupplierQuote {
  id: number
  inquiry_item_id: number
  product_name: string
  supplier_name: string
  supplier_verification: string
  quantity: number
  unit_price: string
  currency_code: string
  moq: number | null
  production_days: number | null
  valid_until: string | null
  supplier_reference: string | null
  notes: string | null
  status: string
  files: PrivateFile[]
}

export interface InquiryItem {
  id: number
  product_slug: string | null
  image_url: string | null
  product_name: string
  reference_url: string | null
  quantity: number
  specifications: Record<string, string> | null
  note: string | null
}

export interface PartnerInquiryRow {
  id: number
  inquiry_number: string
  status: string
  first_item: string | null
  item_count: number
  submitted_at: string
}

export interface PartnerInquiry extends PartnerInquiryRow {
  items: InquiryItem[]
  files: PrivateFile[]
  supplier_quotes: SupplierQuote[]
}

export interface StaffInquiryRow extends PartnerInquiryRow {
  title: string | null
  customer_id: number
  customer_name: string
  assigned_to: number | null
  assigned_name: string | null
  partner_id: number | null
  partner_name: string | null
}

export interface StaffInquiry extends StaffInquiryRow {
  message: string | null
  destination_address: Address | null
  items: InquiryItem[]
  files: PrivateFile[]
  /** Null sans la permission de voir les propositions. */
  supplier_quotes: SupplierQuote[] | null
}

export interface StaffQuoteRow {
  id: number
  quote_number: string
  status: string
  inquiry_id: number
  inquiry_number: string
  order_id: number | null
  customer_id: number
  customer_name: string
  merchandise_subtotal: string
  service_fee: string
  other_fees: string
  /** Hors transport. */
  total_amount: string
  shipping_estimate: string | null
  valid_until: string | null
  created_by: string | null
  created_at: string
}

export interface StaffQuote extends StaffQuoteRow {
  terms: string | null
  payment_terms: string | null
  estimated_delay_days: number | null
  items: {
    id: number
    inquiry_item_id: number
    description: string
    quantity: number
    unit_price: string
    line_total: string
    supplier_quote_id: number | null
    supplier_name: string | null
    supplier_unit_price: string | null
    supplier_currency: string | null
  }[]
}
