import type { Address } from '@/types/address'
import type { PrivateFile } from '@/types/api'

export interface ShipmentRow {
  id: number
  shipment_number: string
  status: string
  transport_mode: string
  carrier: string | null
  tracking_number: string | null
  package_count: number
  weight_kg: string | null
  volume_m3: string | null
  estimated_departure_at: string | null
  departed_at: string | null
  estimated_arrival_at: string | null
  arrived_at: string | null
  created_at: string
  order_id: number
  order_number: string
  customer_name: string
  shipping_partner_id: number | null
  shipping_cost: string | null
  currency_code: string | null
}

export interface Delivery {
  id: number
  status: string
  agent_name: string | null
  agent_phone: string | null
  scheduled_at: string | null
  delivered_at: string | null
  delivery_fee: string | null
  currency_code: string | null
  address: Address
  confirmed_by_name: string | null
  notes: string | null
  confirmation_notes: string | null
  files: PrivateFile[]
}

export interface Shipment extends ShipmentRow {
  group_id: number | null
  items: { id: number; order_item_id: number; product_name: string; quantity: number; package_count: number; weight_kg: string | null; volume_m3: string | null }[]
  events: { id: number; status: string; location: string | null; description: string | null; event_at: string }[]
  deliveries: Delivery[]
  files: PrivateFile[]
}

export interface GroupRow {
  id: number
  group_number: string
  status: string
  transport_mode: string
  shipping_partner_id: number | null
  carrier: string | null
  shipment_count: number
  weight_kg: string | null
  volume_m3: string | null
  total_cost: string | null
  currency_code: string
  closes_at: string | null
  departed_at: string | null
  arrived_at: string | null
  notes: string | null
  created_at: string
}

export interface Group extends GroupRow {
  shipments: { shipment_id: number; shipment_number: string; order_id: number; order_number: string; customer_name: string; package_count: number; weight_kg: string | null; volume_m3: string | null; cost_share: string | null }[]
}

export interface Carrier {
  id: number
  name: string
  service_type: string
  contact_name: string | null
  email: string | null
  phone: string | null
  website_url: string | null
  status: string
  notes: string | null
}
