import { get, post } from '@/services/request'
import type { Order, Shipment } from '../types'

export const getOrder = (id: number) => get<Order>(`/me/orders/${id}`)
export const cancelOrder = (id: number) => post<Order>(`/me/orders/${id}/cancel`)
export const listShipments = (orderId: number) => get<Shipment[]>(`/me/orders/${orderId}/shipments`)
