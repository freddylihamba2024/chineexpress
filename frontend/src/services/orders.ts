import type { OrderRow, OrderStatus } from '@/types/order'
import { getPage } from './request'

export const listOrders = (params: { page?: number; per_page?: number; status?: OrderStatus }) => getPage<OrderRow>('/me/orders', params)

/** Commandes proposées dans un formulaire, les plus récentes d'abord. */
export const recentOrdersQuery = { queryKey: ['me', 'orders', 'recent'], queryFn: async () => (await listOrders({ per_page: 100 })).rows }
