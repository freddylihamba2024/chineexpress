import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ApiError } from '@/services/apiError'
import { clearSession, hasSessionHint, openSession, refreshSession } from '@/services/session'
import { login, logout, register } from '../api/auth'
import type { CurrentUser, Session } from '../types'

export const sessionKey = ['session'] as const

async function restoreSession(): Promise<CurrentUser | null> {
  if (!hasSessionHint()) return null
  try {
    return (await refreshSession()).user
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null
    throw error
  }
}

/** Utilisateur connecté, ou null. Restauré au démarrage grâce au cookie HttpOnly. */
export function useSession() {
  return useQuery({ queryKey: sessionKey, queryFn: restoreSession, staleTime: Infinity, gcTime: Infinity })
}

function useOpenSession<Input>(mutationFn: (input: Input) => Promise<Session>) {
  const client = useQueryClient()
  return useMutation({
    mutationFn,
    onSuccess: (session) => {
      openSession(session)
      client.setQueryData(sessionKey, session.user)
    },
  })
}

export const useLogin = () => useOpenSession(login)

export const useRegister = () => useOpenSession(register)

export function useLogout() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: logout,
    onSuccess: () => {
      clearSession()
      // Aucune donnée de l'ancien compte ne doit rester sur un appareil partagé.
      client.removeQueries({ predicate: ({ queryKey }) => queryKey[0] !== sessionKey[0] })
      client.setQueryData(sessionKey, null)
    },
  })
}
