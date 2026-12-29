import type { InquiryStatus, QuoteStatus } from './types'

interface StatusText {
  label: string
  tone: 'success' | 'warning' | 'error' | 'neutral'
  text: string
}

export const inquiryStatus: Record<InquiryStatus, StatusText> = {
  submitted: { label: 'Envoyée', tone: 'neutral', text: 'Notre équipe va étudier votre demande.' },
  under_review: { label: 'En étude', tone: 'neutral', text: 'Notre équipe étudie votre demande.' },
  supplier_search: { label: 'Recherche en cours', tone: 'neutral', text: 'Nous comparons les prix en Chine.' },
  quoted: { label: 'Devis reçu', tone: 'warning', text: 'Votre devis est prêt. Consultez-le ci-dessous.' },
  accepted: { label: 'Acceptée', tone: 'success', text: 'Vous avez accepté le devis.' },
  converted: { label: 'Commandée', tone: 'success', text: 'Votre commande est créée.' },
  rejected: { label: 'Close', tone: 'error', text: 'Cette demande est close.' },
  cancelled: { label: 'Annulée', tone: 'error', text: 'Cette demande est annulée.' },
}

export const isOpen = (status: InquiryStatus) => ['submitted', 'under_review', 'supplier_search', 'quoted'].includes(status)

export const quoteStatus: Record<QuoteStatus, StatusText> = {
  sent: { label: 'À valider', tone: 'warning', text: 'Ce devis attend votre réponse.' },
  accepted: { label: 'Accepté', tone: 'success', text: 'Vous avez accepté ce devis.' },
  rejected: { label: 'Refusé', tone: 'error', text: 'Vous avez refusé ce devis.' },
  expired: { label: 'Expiré', tone: 'neutral', text: 'La date de validité est passée. Contactez-nous pour un nouveau devis.' },
  withdrawn: { label: 'Retiré', tone: 'neutral', text: 'Ce devis n’est plus valable.' },
}
