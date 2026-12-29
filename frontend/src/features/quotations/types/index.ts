import type { PrivateFile } from '@/types/api'

export type InquiryStatus =
  | 'submitted' | 'under_review' | 'supplier_search' | 'quoted' | 'accepted' | 'rejected' | 'cancelled' | 'converted'

/** Un brouillon n'est jamais envoyé au client. */
export type QuoteStatus = 'sent' | 'accepted' | 'rejected' | 'expired' | 'withdrawn'

export interface InquiryRow {
  id: number
  inquiry_number: string
  status: InquiryStatus
  first_item: string | null
  item_count: number
  submitted_at: string
}

export interface Inquiry extends InquiryRow {
  message: string | null
  items: {
    id: number
    product_slug: string | null
    image_url: string | null
    product_name: string
    reference_url: string | null
    quantity: number
    note: string | null
  }[]
  files: PrivateFile[]
}

export interface QuoteRow {
  id: number
  quote_number: string
  status: QuoteStatus
  inquiry_id: number
  inquiry_number: string
  merchandise_subtotal: string
  service_fee: string
  other_fees: string
  /** Hors transport. */
  total_amount: string
  shipping_estimate: string | null
  valid_until: string | null
  sent_at: string | null
}

export interface Quote extends QuoteRow {
  terms: string | null
  payment_terms: string | null
  estimated_delay_days: number | null
  items: { id: number; description: string; quantity: number; unit_price: string; line_total: string }[]
}
