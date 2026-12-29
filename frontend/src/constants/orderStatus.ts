import type { OrderRow, OrderStatus } from '@/types/order'
import { toCents } from '@/utils/money'

export const orderStatus: Record<OrderStatus, { label: string; tone: 'success' | 'warning' | 'error' | 'neutral' }> = {
  awaiting_payment: { label: 'En attente de paiement', tone: 'warning' },
  confirmed: { label: 'Confirmée', tone: 'neutral' },
  procurement: { label: 'Achat en Chine', tone: 'neutral' },
  in_production: { label: 'En préparation', tone: 'neutral' },
  ready_to_ship: { label: 'Prête à expédier', tone: 'neutral' },
  shipping: { label: 'En transport', tone: 'neutral' },
  arrived: { label: 'Arrivée en RDC', tone: 'neutral' },
  delivery: { label: 'En livraison', tone: 'neutral' },
  completed: { label: 'Terminée', tone: 'success' },
  on_hold: { label: 'En pause', tone: 'warning' },
  cancelled: { label: 'Annulée', tone: 'error' },
}

export type Purpose = 'merchandise' | 'shipping'

/** Reste à payer en centimes ; une commande close ne se paie plus. */
export function dueCents(order: OrderRow, purpose: Purpose): number {
  if (order.status === 'completed' || order.status === 'cancelled') return 0
  return toCents(purpose === 'shipping' ? order.shipping_due : order.amount_due)
}

export const payUrl = (orderId: number, purpose: Purpose) =>
  `/compte/paiements/nouveau?commande=${orderId}${purpose === 'shipping' ? '&objet=transport' : ''}`
