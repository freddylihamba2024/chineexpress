import { http } from '@/services/http'
import type { ApiSuccess } from '@/types/api'
import type { Health } from '../types/health'

export async function getHealth(signal?: AbortSignal): Promise<Health> {
  const response = await http.get<ApiSuccess<Health>>('/health', {
    signal,
    // 503 porte aussi un état exploitable : API joignable, base coupée.
    validateStatus: (status) => status === 200 || status === 503,
  })

  // Un proxy peut aussi répondre 503, sans le format de l'API.
  if (!response.data?.data) throw new Error('Réponse inattendue du service.')

  return response.data.data
}
