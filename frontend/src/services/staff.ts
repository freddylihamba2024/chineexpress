import type { Option } from '@/constants/statuses'
import { get, getPage } from './request'

export interface Named {
  id: number
  name: string
}

/** Permission que doit avoir la personne à qui l'on confie un dossier. */
type Task = 'inquiries.update' | 'supplier_quotes.create' | 'purchases.update_assigned' | 'support.reply'

const toOptions = (rows: Named[]): Option[] => rows.map(({ id, name }) => [String(id), name])

export const staffQuery = (permission: Task) => ({
  queryKey: ['staff-options', permission],
  queryFn: async () => toOptions(await get<Named[]>('/admin/staff-options', { permission })),
  staleTime: 5 * 60_000,
})

export const searchSuppliers = async (search: string) => toOptions((await getPage<Named>('/admin/suppliers', { search, status: 'active', per_page: 50 })).rows)

export const partnersQuery = {
  queryKey: ['/admin/shipping-partners', { active: 1 }],
  queryFn: async () => toOptions(await get<Named[]>('/admin/shipping-partners', { active: 1 })),
}

/** Commande vue par l'équipe, pour préparer un achat, une expédition ou un paiement. */
export interface OrderSummary {
  id: number
  order_number: string
  customer_name: string
  amount_due: string
  shipping_due: string
  items: { id: number; product_name: string; quantity: number }[]
}

export const orderQuery = (id: number) => ({ queryKey: ['/admin/orders', id, 'summary'], queryFn: () => get<OrderSummary>(`/admin/orders/${id}`) })
