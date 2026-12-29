import type { Address } from '@/types/address'
import type { PrivateFile } from '@/types/api'
import type { OrderRow, OrderStatus } from '@/types/order'

export interface Order extends OrderRow {
  quote_id: number | null
  quote_number: string | null
  customer_note: string | null
  delivery_address: Address | null
  items: {
    id: number
    image_url: string | null
    product_name: string
    quantity: number
    unit_price: string
    line_total: string
  }[]
  history: { status: OrderStatus; changed_at: string }[]
}

export type ShipmentStatus =
  | 'preparing' | 'picked_up' | 'in_transit' | 'customs' | 'arrived' | 'out_for_delivery' | 'delivered' | 'exception' | 'cancelled'

export type DeliveryStatus = 'pending' | 'scheduled' | 'out_for_delivery' | 'delivered' | 'failed' | 'returned'

export interface Delivery {
  id: number
  status: DeliveryStatus
  agent_name: string | null
  agent_phone: string | null
  scheduled_at: string | null
  delivered_at: string | null
  delivery_fee: string | null
  currency_code: string | null
  confirmed_by_name: string | null
}

export interface Shipment {
  id: number
  shipment_number: string
  status: ShipmentStatus
  transport_mode: string
  carrier: string | null
  tracking_number: string | null
  package_count: number
  weight_kg: string | null
  volume_m3: string | null
  estimated_arrival_at: string | null
  arrived_at: string | null
  items: { id: number; product_name: string; quantity: number }[]
  events: { id: number; status: ShipmentStatus; location: string | null; description: string | null; event_at: string }[]
  deliveries: Delivery[]
  files: PrivateFile[]
}
