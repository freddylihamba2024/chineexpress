import axios from 'axios'
import { env } from '@/constants/env'
import { toApiError } from './apiError'

export const httpConfig = {
  baseURL: env.apiBaseUrl,
  timeout: 15_000,
  withCredentials: true,
  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
}

/** Routes /auth : aucun jeton ni renouvellement automatique. */
export const authHttp = axios.create(httpConfig)

authHttp.interceptors.response.use(undefined, (error: unknown) => Promise.reject(toApiError(error)))
