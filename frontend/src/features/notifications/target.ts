import type { Space } from '@/features/auth/home'
import type { Notification } from './types'

const customer: Record<string, string> = { inquiry: 'demandes', quote: 'devis', order: 'commandes', payment: 'paiements', conversation: 'messages' }

const pages: Record<Space, Record<string, string>> = {
  '/compte': customer,
  '/admin': { ...customer, purchase: 'achats' },
  '/partenaire': { inquiry: 'demandes', purchase: 'achats' },
}

const names: Record<string, string> = { inquiry: 'Demande', quote: 'Devis', order: 'Commande', payment: 'Paiement', conversation: 'Message', purchase: 'Achat' }

/** Type du dossier concerné, ou null pour une annonce générale. */
export const targetName = (target: Notification['target']) => (target && names[target.type]) ?? null

/** Page du dossier concerné dans l'espace du lecteur, ou null pour une annonce générale. */
export function targetUrl(target: Notification['target'], space: Space): string | null {
  const page = target && pages[space][target.type]
  return page ? `${space}/${page}/${target.id}` : null
}
