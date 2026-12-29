import { AxiosError, type AxiosAdapter, type AxiosResponse, type InternalAxiosRequestConfig } from 'axios'
import { beforeEach, expect, it, vi } from 'vitest'
import { authHttp } from '@/services/authHttp'
import { http } from '@/services/http'
import { clearSession, getAccessToken, onSessionExpired, openSession } from '@/services/session'
import type { Session } from '@/features/auth/types'

const session = (access_token: string) => ({ access_token, expires_in: 900, user: {} }) as Session

function reply(config: InternalAxiosRequestConfig, status: number, data: unknown): Promise<AxiosResponse> {
  const response = { config, status, data, statusText: '', headers: {} } as AxiosResponse
  return status < 400 ? Promise.resolve(response) : Promise.reject(new AxiosError('', undefined, config, null, response))
}

const refresh = vi.fn<AxiosAdapter>()
const expired = vi.fn()

beforeEach(() => {
  refresh.mockReset()
  expired.mockReset()
  onSessionExpired(expired)
  authHttp.defaults.adapter = refresh
  http.defaults.adapter = (config) =>
    config.headers.get('Authorization') === 'Bearer neuf' ? reply(config, 200, 'ok') : reply(config, 401, null)
  openSession(session('ancien'))
})

it('renouvelle le jeton une seule fois pour plusieurs requêtes, puis les rejoue', async () => {
  refresh.mockImplementation((config) => reply(config, 200, { data: session('neuf') }))

  const responses = await Promise.all([http.get('/a'), http.get('/b'), http.get('/c')])

  expect(responses.map(({ data }) => data)).toEqual(['ok', 'ok', 'ok'])
  expect(refresh).toHaveBeenCalledTimes(1)
})

it('ferme la session quand l’API refuse le renouvellement', async () => {
  refresh.mockImplementation((config) => reply(config, 401, null))

  await expect(http.get('/a')).rejects.toMatchObject({ status: 401 })
  expect(getAccessToken()).toBeNull()
  expect(expired).toHaveBeenCalledOnce()
})

it('garde la session en cas de coupure réseau', async () => {
  refresh.mockRejectedValue(new AxiosError('Network Error'))

  await expect(http.get('/a')).rejects.toMatchObject({ code: 'network_error' })
  expect(getAccessToken()).toBe('ancien')
  expect(expired).not.toHaveBeenCalled()
})

it('ne tente rien pour un visiteur', async () => {
  clearSession()
  await expect(http.get('/a')).rejects.toMatchObject({ status: 401 })
  expect(refresh).not.toHaveBeenCalled()
})
