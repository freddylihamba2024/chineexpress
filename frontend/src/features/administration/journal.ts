export const entities: Record<string, string> = {
  user: 'Compte', role: 'Rôle', setting: 'Réglage', exchange_rate: 'Taux de change', inquiry: 'Demande', supplier_quote: 'Proposition fournisseur', quote: 'Devis',
  order: 'Commande', payment: 'Paiement', refund: 'Remboursement', purchase_order: 'Achat', supplier_disbursement: 'Versement fournisseur', supplier: 'Fournisseur',
  shipment: 'Expédition', delivery: 'Livraison', shipment_group: 'Groupage', shipping_partner: 'Transporteur', product: 'Produit', product_variant: 'Variante',
  category: 'Catégorie', catalog_import: 'Import', conversation: 'Conversation',
}

const verbs: Record<string, string> = {
  created: 'création', updated: 'modification', deleted: 'suppression', status_changed: 'changement de statut', step_changed: 'changement d’étape', assigned: 'attribution',
  sent: 'envoi', accepted: 'acceptation', rejected: 'refus', withdrawn: 'retrait', cancelled: 'annulation', confirmed: 'confirmation', declared: 'déclaration', requested: 'demande',
  recorded: 'saisie', closed: 'clôture', planned: 'planification', captured: 'capture', submitted: 'ajout', decided: 'décision', issue_reported: 'difficulté signalée',
  shipping_priced: 'prix du transport', attributes_changed: 'caractéristiques', source_added: 'lien ajouté', source_removed: 'lien retiré', price_tiers_changed: 'paliers de prix',
  permissions_changed: 'changement de permissions', roles_changed: 'changement de rôles', password_changed: 'nouveau mot de passe', phone_verified: 'téléphone vérifié', email_verified: 'e-mail vérifié',
  shipment_added: 'expédition ajoutée', shipment_removed: 'expédition retirée', product_linked: 'produit lié', verification_changed: 'vérification',
  cost_recorded: 'coût ajouté', cost_removed: 'coût retiré', login: 'connexion', refresh_token_reused: 'session suspecte fermée',
}

/** Montants d'un devis ; les autres champs gardent leur nom technique. */
export const fieldNames: Record<string, string> = {
  merchandise: 'Marchandise', service_fee: 'Frais de service', expected_fee: 'Frais prévus', fee_reason: 'Motif', reduced_prices: 'Prix réduits', other_fees: 'Autres frais', shipping_estimate: 'Transport estimé', shipping_amount: 'Transport', total: 'Total', valid_until: 'Valable jusqu’au',
}

/** « order.status_changed » → « Commande : changement de statut ». */
export function describe(action: string, entity: string): string {
  const verb = action.slice(action.indexOf('.') + 1)
  return `${entities[entity] ?? entity} : ${verbs[verb] ?? verb.replaceAll('_', ' ')}`
}

const pages: Record<string, string> = {
  inquiry: 'demandes', quote: 'devis', order: 'commandes', payment: 'paiements', purchase_order: 'achats', supplier: 'fournisseurs',
  shipment: 'expeditions', shipment_group: 'groupages', product: 'produits', catalog_import: 'imports', conversation: 'messages',
}

export const recordUrl = (entity: string, id: number | null) => (id !== null && pages[entity] ? `/admin/${pages[entity]}/${id}` : null)
