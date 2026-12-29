import { QueryClient } from '@tanstack/react-query'
import { sessionKey } from '@/features/auth/hooks/useSession'
import { toApiError } from '@/services/apiError'
import { onSessionExpired } from '@/services/session'

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      // Une erreur 4xx ne se corrige pas en réessayant.
      retry: (failures, error) => {
        const { status } = toApiError(error)
        return failures < 2 && (status === null || status >= 500)
      },
    },
  },
})

onSessionExpired(() => {
  queryClient.setQueryData(sessionKey, null)
})
