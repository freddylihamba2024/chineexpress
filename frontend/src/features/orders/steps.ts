import type { OrderStatus } from '@/types/order'
import type { Order } from './types'

/** Parcours normal, dans l'ordre. */
const path = ['awaiting_payment', 'confirmed', 'procurement', 'in_production', 'ready_to_ship', 'shipping', 'arrived', 'delivery', 'completed'] as const

const labels: Record<(typeof path)[number], string> = {
  awaiting_payment: 'Paiement de la marchandise',
  confirmed: 'Commande confirmée',
  procurement: 'Achat en Chine',
  in_production: 'Préparation',
  ready_to_ship: 'Prête à expédier',
  shipping: 'Transport international',
  arrived: 'Arrivée en RDC',
  delivery: 'Livraison',
  completed: 'Terminée',
}

export interface Step {
  label: string
  state: 'done' | 'current' | 'todo'
  date: string | null
}

const rank = (status: OrderStatus) => (path as readonly OrderStatus[]).indexOf(status)

/** En pause ou annulée, la commande reste à la dernière étape atteinte. Une étape sautée n'a pas de date. */
export function orderSteps({ status, history, created_at }: Pick<Order, 'status' | 'history' | 'created_at'>): Step[] {
  const reached = rank(status) >= 0 ? rank(status) : Math.max(0, ...history.map((step) => rank(step.status)))

  return path.map((step, index) => ({
    label: labels[step],
    state: index < reached || status === 'completed' ? 'done' : index === reached ? 'current' : 'todo',
    date: index > reached ? null : (history.findLast((entry) => entry.status === step)?.changed_at ?? (index === 0 ? created_at : null)),
  }))
}
