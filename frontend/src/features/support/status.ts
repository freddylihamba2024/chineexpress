import type { ConversationStatus } from './types'

export const conversationStatus: Record<ConversationStatus, { label: string; tone: 'success' | 'warning' | 'muted' }> = {
  open: { label: 'En attente de réponse', tone: 'warning' },
  pending: { label: 'Répondu', tone: 'success' },
  closed: { label: 'Close', tone: 'muted' },
}
