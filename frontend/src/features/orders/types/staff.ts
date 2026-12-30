import type { Address } from '@/types/address'
import type { OrderRow, OrderStatus } from '@/types/order'

export interface StaffOrderRow extends OrderRow {
  customer_id: number
  customer_name: string
  customer_phone: string
  /** Totalité payée, ou acompte accepté. */
  purchase_allowed: boolean
}

export interface StaffOrder extends StaffOrderRow {
  quote_id: number | null
  quote_number: string | null
  inquiry_id: number | null
  inquiry_number: string | null
  customer_note: string | null
  internal_note: string | null
  delivery_address: Address | null
  items: { id: number; image_url: string | null; product_name: string; quantity: number; unit_price: string; line_total: string }[]
  history: { status: OrderStatus; note: string | null; changed_at: string; changed_by: string | null }[]
}

/** Montants en USD ; null si un taux de change manque. */
export interface OrderProfit {
  received: string
  supplier_cost: string | null
  shipping_cost: string | null
  other_costs: string
  total_costs: string | null
  profit: string | null
  /** Commande close, rien ne manque. */
  is_final: boolean
  /** Ce qui peut encore changer le gain. */
  missing: string[]
  costs: { id: number; category: string; amount: string; note: string | null; created_by: string | null; created_at: string }[]
}
