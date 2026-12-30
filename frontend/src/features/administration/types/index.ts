import type { Address } from '@/types/address'

type Counts = Record<string, number> | null

/** Une section vaut null sans la permission de la lire. */
export interface AdminDashboard {
  by_status: Record<'inquiries' | 'quotes' | 'orders' | 'purchases' | 'shipments' | 'conversations', Counts>
  alerts: Record<'unassigned_inquiries' | 'purchases_with_issue' | 'pending_payments' | 'open_refunds', number | null>
  payments: { pending_amount: string; received_this_month: string } | null
  customers: { total: number; new_this_month: number } | null
}

export interface SalesPoint {
  /** « 2026-12-28 », ou « 2026-12 » au-delà de trois mois. */
  period: string
  amount: string
  payments: number
}

export interface SalesReport {
  from: string
  to: string
  confirmed_orders: number
  merchandise: string
  service_fees: string
  other_fees: string
  total: string
  received_merchandise: string
  received_shipping: string
  refunded: string
  net_received: string
  series: SalesPoint[]
  top_products: { product_name: string; quantity: number; amount: string }[]
  supplier_disbursements: { currency_code: string; amount: string }[] | null
}

export interface CustomerRow {
  id: number
  name: string
  company_name: string | null
  account_type: string
  phone: string
  email: string | null
  city: string | null
  order_count: number
  status: string
  created_at: string
}

export interface User {
  id: number
  first_name: string
  last_name: string
  email: string | null
  phone: string
  phone_verified: boolean
  status: string
  roles: string[]
  last_login_at: string | null
  created_at: string
}

export interface Customer {
  profile: User & { account_type: string }
  company: { company_name: string | null; rccm_number: string | null; tax_number: string | null } | null
  addresses: Address[]
  activity: { inquiries: number; orders: number; amount_paid: string; last_order_at: string | null }
}

export interface Role {
  id: number
  code: string
  name: string
  description: string | null
  editable: boolean
  /** Comptes actifs. */
  member_count: number
  permissions: string[]
}

export interface RoleList {
  roles: Role[]
  permissions: { code: string; name: string; module: string }[]
}

export interface LogEntry {
  id: number
  action: string
  entity_type: string
  entity_id: number | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  ip_address: string | null
  created_at: string
  user: { id: number; name: string } | null
}

export interface Setting {
  key: string
  value: unknown
}

/** Commandes terminées ou annulées sur la période, en USD. */
export interface ProfitReport {
  from: string
  to: string
  orders: number
  incomplete: number
  received: string
  total_costs: string
  profit: string
  average: string | null
  rows: {
    order_id: number
    order_number: string
    customer_name: string
    status: string
    closed_at: string
    received: string
    total_costs: string | null
    profit: string | null
    is_final: boolean
  }[]
}
