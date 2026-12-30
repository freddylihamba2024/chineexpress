import axios, { isAxiosError, type InternalAxiosRequestConfig } from 'axios'
import { toApiError } from './apiError'
import { httpConfig } from './authHttp'
import { getAccessToken, refreshSession } from './session'

type RetriableRequest = InternalAxiosRequestConfig & { retried?: boolean }

/** Client HTTP unique : aucun composant n'appelle Axios directement. */
export const http = axios.create(httpConfig)

http.interceptors.request.use((config) => {
  const token = getAccessToken()
  if (token) config.headers.set('Authorization', `Bearer ${token}`)
  return config
})

http.interceptors.response.use(undefined, async (error: unknown) => {
  const request = isAxiosError(error) ? (error.config as RetriableRequest | undefined) : undefined

  // Jeton d'accès expiré : renouveler une fois, puis rejouer la requête.
  if (isAxiosError(error) && error.response?.status === 401 && request && !request.retried && getAccessToken()) {
    request.retried = true
    await refreshSession()
    return http(request)
  }

  // Un téléchargement refusé arrive en blob : relire le message de l'API.
  if (isAxiosError(error) && error.response?.data instanceof Blob) {
    error.response.data = await error.response.data.text().then(JSON.parse).catch(() => null)
  }

  throw toApiError(error)
})
