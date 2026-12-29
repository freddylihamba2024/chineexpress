import type { ApiSuccess } from '@/types/api'
import type { Session } from '@/features/auth/types'
import { ApiError } from './apiError'
import { authHttp } from './authHttp'

/** Simple indice : évite d'interroger l'API pour un visiteur jamais connecté. Ce n'est pas un secret. */
const HINT_KEY = 'ce.session'

let accessToken: string | null = null
let pendingRefresh: Promise<Session> | null = null
let onExpired: () => void = () => {}

export const getAccessToken = () => accessToken

export const hasSessionHint = () => localStorage.getItem(HINT_KEY) === '1'

export function onSessionExpired(callback: () => void): void {
  onExpired = callback
}

/** Le jeton d'accès reste en mémoire : jamais dans localStorage. */
export function openSession(session: Session): void {
  accessToken = session.access_token
  localStorage.setItem(HINT_KEY, '1')
}

export function clearSession(): void {
  accessToken = null
  localStorage.removeItem(HINT_KEY)
}

/** Un seul renouvellement à la fois, partagé par toutes les requêtes en attente. */
export function refreshSession(): Promise<Session> {
  pendingRefresh ??= authHttp
    .post<ApiSuccess<Session>>('/auth/refresh')
    .then(({ data }) => {
      openSession(data.data)
      return data.data
    })
    .catch((error: unknown) => {
      // Une coupure réseau ne déconnecte pas ; seul un refus de l'API le fait.
      if (error instanceof ApiError && error.status === 401) {
        clearSession()
        onExpired()
      }
      throw error
    })
    .finally(() => {
      pendingRefresh = null
    })

  return pendingRefresh
}
