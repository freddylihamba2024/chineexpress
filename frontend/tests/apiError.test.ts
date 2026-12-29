import { AxiosError, type AxiosResponse } from 'axios'
import { describe, expect, it } from 'vitest'
import { toApiError } from '@/services/apiError'

function httpError(status: number, data: unknown): AxiosError {
  return new AxiosError('échec', undefined, undefined, undefined, { status, data } as AxiosResponse)
}

describe('toApiError', () => {
  it('reprend le message et les champs renvoyés par l’API', () => {
    const error = toApiError(
      httpError(422, {
        error: { code: 'validation_failed', message: 'Invalide.', fields: { phone: 'Requis.' }, request_id: 'abc' },
      }),
    )

    expect(error).toMatchObject({ status: 422, code: 'validation_failed', fields: { phone: 'Requis.' }, requestId: 'abc' })
  })

  it('n’affiche pas une réponse HTML de proxy', () => {
    expect(toApiError(httpError(502, '<html>'))).toMatchObject({ status: 502, code: 'http_error' })
  })

  it('distingue une coupure réseau', () => {
    expect(toApiError(new AxiosError('Network Error')).code).toBe('network_error')
  })
})
