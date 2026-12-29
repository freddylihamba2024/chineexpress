import { get } from '@/services/request'
import type { OrderRow } from '@/types/order'

export interface CustomerDashboard {
  open_inquiries: number
  quotes_to_answer: number
  active_orders: number
  amount_due: string
  recent_orders: OrderRow[]
}

export const getCustomerDashboard = () => get<CustomerDashboard>('/me/dashboard')
