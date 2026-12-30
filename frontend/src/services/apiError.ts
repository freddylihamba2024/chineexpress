import { isAxiosError } from 'axios'
import type { ApiErrorBody } from '@/types/api'

interface ApiErrorDetails {
  status: number | null
  code: string
  message: string
  fields?: Record<string, string>
  requestId?: string
}

/** Forme unique des erreurs manipulées par l'interface. */
export class ApiError extends Error {
  readonly status: number | null
  readonly code: string
  readonly fields: Record<string, string>
  readonly requestId: string | undefined

  constructor(details: ApiErrorDetails) {
    super(details.message)
    this.name = 'ApiError'
    this.status = details.status
    this.code = details.code
    this.fields = details.fields ?? {}
    this.requestId = details.requestId
  }
}

function isApiErrorBody(body: unknown): body is ApiErrorBody {
  const error = (body as Partial<ApiErrorBody> | null | undefined)?.error
  return typeof error?.code === 'string' && typeof error.message === 'string'
}

export function toApiError(error: unknown): ApiError {
  if (error instanceof ApiError) return error

  if (isAxiosError(error)) {
    if (!error.response) {
      return new ApiError({
        status: null,
        code: 'network_error',
        message: 'Connexion impossible. Vérifiez votre accès à Internet.',
      })
    }

    const { status, data } = error.response
    if (isApiErrorBody(data)) {
      const { code, message, fields, request_id: requestId } = data.error
      return new ApiError({ status, code, message, fields, requestId })
    }

    // Réponse de l'hébergeur, pas de l'API : le code dit s'il bloque (403, 429) ou s'il est en panne (5xx).
    return new ApiError({ status, code: 'http_error', message: `Le service est momentanément indisponible (code ${status}).` })
  }

  return new ApiError({ status: null, code: 'unexpected_error', message: 'Une erreur inattendue est survenue.' })
}
