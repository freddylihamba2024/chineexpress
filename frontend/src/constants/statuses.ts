export interface Status {
  label: string
  tone: 'success' | 'warning' | 'error' | 'muted' | 'neutral'
}

type Statuses = Record<string, Status>

/** Libellés vus par l'équipe. Ceux des clients sont dans chaque fonctionnalité. */
export const inquiryStatuses: Statuses = {
  submitted: { label: 'Nouvelle', tone: 'warning' },
  under_review: { label: 'En étude', tone: 'neutral' },
  supplier_search: { label: 'Recherche fournisseur', tone: 'neutral' },
  quoted: { label: 'Devis envoyé', tone: 'neutral' },
  accepted: { label: 'Acceptée', tone: 'success' },
  converted: { label: 'Commandée', tone: 'success' },
  rejected: { label: 'Refusée', tone: 'muted' },
  cancelled: { label: 'Annulée', tone: 'muted' },
}

export const quoteStatuses: Statuses = {
  draft: { label: 'Brouillon', tone: 'warning' },
  sent: { label: 'Envoyé', tone: 'neutral' },
  accepted: { label: 'Accepté', tone: 'success' },
  rejected: { label: 'Refusé', tone: 'error' },
  expired: { label: 'Expiré', tone: 'muted' },
  withdrawn: { label: 'Retiré', tone: 'muted' },
}

export const supplierQuoteStatuses: Statuses = {
  received: { label: 'À étudier', tone: 'warning' },
  selected: { label: 'Retenue', tone: 'success' },
  rejected: { label: 'Écartée', tone: 'muted' },
  expired: { label: 'Expirée', tone: 'muted' },
}

export const orderPaymentStatuses: Statuses = {
  unpaid: { label: 'Non payée', tone: 'error' },
  partially_paid: { label: 'Payée en partie', tone: 'warning' },
  paid: { label: 'Payée', tone: 'success' },
  refunded: { label: 'Remboursée', tone: 'muted' },
  partially_refunded: { label: 'Remboursée en partie', tone: 'muted' },
}

export const paymentStatuses: Statuses = {
  pending: { label: 'À vérifier', tone: 'warning' },
  successful: { label: 'Confirmé', tone: 'success' },
  failed: { label: 'Rejeté', tone: 'error' },
  cancelled: { label: 'Retiré par le client', tone: 'muted' },
  refunded: { label: 'Remboursé', tone: 'muted' },
  initiated: { label: 'Commencé', tone: 'muted' },
}

export const refundStatuses: Statuses = {
  requested: { label: 'À approuver', tone: 'warning' },
  approved: { label: 'Approuvé, à verser', tone: 'warning' },
  processing: { label: 'Versement en cours', tone: 'neutral' },
  completed: { label: 'Versé', tone: 'success' },
  rejected: { label: 'Refusé', tone: 'muted' },
  failed: { label: 'Échoué', tone: 'error' },
}

export const purchaseStatuses: Statuses = {
  draft: { label: 'Brouillon', tone: 'warning' },
  pending_approval: { label: 'À approuver', tone: 'warning' },
  approved: { label: 'Approuvé', tone: 'neutral' },
  sent: { label: 'Envoyé au fournisseur', tone: 'neutral' },
  partially_paid: { label: 'Payé en partie', tone: 'neutral' },
  paid: { label: 'Payé', tone: 'neutral' },
  in_progress: { label: 'En cours', tone: 'neutral' },
  received: { label: 'Reçu', tone: 'success' },
  cancelled: { label: 'Annulé', tone: 'muted' },
}

/** Dans l'ordre du parcours. */
export const purchaseSteps: Statuses = {
  pending: { label: 'En attente', tone: 'warning' },
  supplier_payment: { label: 'Paiement du fournisseur', tone: 'neutral' },
  supplier_confirmed: { label: 'Commande confirmée', tone: 'neutral' },
  in_preparation: { label: 'En préparation', tone: 'neutral' },
  goods_ready: { label: 'Marchandise prête', tone: 'success' },
  awaiting_shipment: { label: 'En attente d’expédition', tone: 'neutral' },
  shipped: { label: 'Expédiée', tone: 'success' },
  issue: { label: 'Difficulté signalée', tone: 'error' },
}

export const disbursementStatuses: Statuses = {
  pending: { label: 'À verser', tone: 'warning' },
  processing: { label: 'En cours', tone: 'neutral' },
  successful: { label: 'Versé', tone: 'success' },
  failed: { label: 'Échoué', tone: 'error' },
  reversed: { label: 'Annulé', tone: 'muted' },
}

export const shipmentStatuses: Statuses = {
  preparing: { label: 'En préparation', tone: 'neutral' },
  picked_up: { label: 'Prise en charge', tone: 'neutral' },
  in_transit: { label: 'En transit', tone: 'neutral' },
  customs: { label: 'En douane', tone: 'warning' },
  arrived: { label: 'Arrivée en RDC', tone: 'success' },
  out_for_delivery: { label: 'En livraison', tone: 'neutral' },
  delivered: { label: 'Remise au client', tone: 'success' },
  exception: { label: 'Incident', tone: 'error' },
  cancelled: { label: 'Annulée', tone: 'muted' },
}

export const deliveryStatuses: Statuses = {
  pending: { label: 'À planifier', tone: 'warning' },
  scheduled: { label: 'Planifiée', tone: 'neutral' },
  out_for_delivery: { label: 'En livraison', tone: 'neutral' },
  delivered: { label: 'Livrée', tone: 'success' },
  failed: { label: 'Échec', tone: 'error' },
  returned: { label: 'Retournée', tone: 'muted' },
}

export const groupStatuses: Statuses = {
  open: { label: 'Ouvert', tone: 'warning' },
  closed: { label: 'Clôturé', tone: 'neutral' },
  departed: { label: 'Parti', tone: 'neutral' },
  arrived: { label: 'Arrivé', tone: 'success' },
  cancelled: { label: 'Annulé', tone: 'muted' },
}

export const conversationStatuses: Statuses = {
  open: { label: 'À répondre', tone: 'warning' },
  pending: { label: 'Répondue', tone: 'success' },
  closed: { label: 'Close', tone: 'muted' },
}

export const accountStatuses: Statuses = {
  active: { label: 'Actif', tone: 'success' },
  pending: { label: 'En attente', tone: 'warning' },
  suspended: { label: 'Suspendu', tone: 'error' },
  closed: { label: 'Fermé', tone: 'muted' },
}

export const verificationStatuses: Statuses = {
  unverified: { label: 'Non vérifié', tone: 'warning' },
  in_review: { label: 'En vérification', tone: 'neutral' },
  verified: { label: 'Vérifié', tone: 'success' },
  rejected: { label: 'Refusé', tone: 'error' },
}

export const activeStatuses: Statuses = {
  active: { label: 'Actif', tone: 'success' },
  inactive: { label: 'Inactif', tone: 'muted' },
  blocked: { label: 'Bloqué', tone: 'error' },
}

export const transportModes = { air: 'Aérien', sea: 'Maritime', road: 'Routier', multimodal: 'Multimodal', other: 'Autre' } as const
export const supplierTypes = { manufacturer: 'Fabricant', trading_company: 'Société de négoce', wholesaler: 'Grossiste', other: 'Autre' } as const

export type Option = [value: string, label: string]

/** Choix d'une liste déroulante, limités ou non à certaines valeurs. */
export const statusOptions = (statuses: Statuses, only: string[] = Object.keys(statuses)): Option[] => only.map((value) => [value, statuses[value]?.label ?? value])
export const labelOptions = (labels: Record<string, string>): Option[] => Object.entries(labels)
export const labelOf = (labels: Record<string, string>, value: string | null) => (value === null ? null : (labels[value] ?? value))
