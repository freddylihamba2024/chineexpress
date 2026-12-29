import type { ImportStatus, ProductStatus } from './types'

type Tone = 'success' | 'warning' | 'error' | 'muted' | 'neutral'

export const importStatus: Record<ImportStatus, { label: string; tone: Tone }> = {
  needs_review: { label: 'À relire', tone: 'warning' },
  completed: { label: 'Ajouté', tone: 'success' },
  failed: { label: 'Rejeté', tone: 'muted' },
  queued: { label: 'En attente', tone: 'neutral' },
  processing: { label: 'En cours', tone: 'neutral' },
}

export const productStatus: Record<ProductStatus, { label: string; tone: Tone }> = {
  draft: { label: 'Brouillon', tone: 'neutral' },
  pending_review: { label: 'À valider', tone: 'warning' },
  published: { label: 'Publié', tone: 'success' },
  rejected: { label: 'Refusé', tone: 'error' },
  archived: { label: 'Archivé', tone: 'muted' },
}
