export type OrderStatus =
  | 'awaiting_payment' | 'confirmed' | 'procurement' | 'in_production' | 'ready_to_ship' | 'shipping' | 'arrived' | 'delivery' | 'completed'
  | 'on_hold' | 'cancelled'

export interface OrderRow {
  id: number
  order_number: string
  status: OrderStatus
  payment_status: 'unpaid' | 'partially_paid' | 'paid' | 'refunded' | 'partially_refunded'
  first_item: string | null
  item_count: number
  merchandise_subtotal: string
  service_fee: string
  other_fees: string
  /** Hors transport. */
  total_amount: string
  amount_paid: string
  amount_due: string
  /** Null tant que la marchandise n'est pas pesée. */
  shipping_amount: string | null
  shipping_paid: string
  shipping_due: string
  /** Acompte accepté pour lancer l'achat ; null : la totalité est demandée. */
  deposit: { percent: number; amount: string; message: string | null } | null
  created_at: string
  /** Paiement demandé reçu : la totalité, ou l'acompte. */
  confirmed_at: string | null
}
