import type { ReactNode } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { Button } from '@/components/ui/Button'
import { ApiError } from '@/services/apiError'
import { homeOf, type Space } from '../home'
import { useSession } from '../hooks/useSession'
import type { CurrentUser } from '../types'

function Centered({ children }: { children: ReactNode }) {
  return <main className="flex min-h-screen flex-col items-center justify-center gap-gutter-lg p-page-margin-mobile">{children}</main>
}

function SessionGate({ children }: { children: (user: CurrentUser | null) => ReactNode }) {
  const { data, isPending, error, refetch, isFetching } = useSession()

  if (isPending) return <Centered><p role="status">Chargement…</p></Centered>

  if (error) {
    return (
      <Centered>
        <p role="alert">{error instanceof ApiError ? error.message : 'Connexion au service impossible.'}</p>
        <Button disabled={isFetching} onClick={() => void refetch()}>Réessayer</Button>
      </Centered>
    )
  }

  return children(data)
}

/** Confort d'affichage seulement : l'API vérifie elle-même chaque permission. */
export function RequireAuth({ permission, role, space }: { permission?: string; role?: string; space?: Space }) {
  const location = useLocation()

  return (
    <SessionGate>
      {(user) => {
        if (!user) return <Navigate to="/connexion" replace state={{ from: location.pathname + location.search }} />
        const home = homeOf(user)
        if ((space && space !== home) || (permission && !user.permissions.includes(permission))) return <Navigate to={home} replace />
        // Le profil est ouvert à tous les comptes : pas de boucle de redirection.
        if (role && !user.roles.includes(role)) return <Navigate to={home === '/compte' ? '/compte/profil' : home} replace />
        return <Outlet />
      }}
    </SessionGate>
  )
}

export function GuestOnly() {
  const { pathname, state } = useLocation() as { pathname: string; state: { from?: string } | null }

  return (
    <SessionGate>
      {(user) => {
        if (!user) return <Outlet />
        // Le compte vient d'être créé : proposer de saisir le code reçu, sans perdre la page demandée.
        if (pathname === '/inscription' && user.email && !user.email_verified) return <Navigate to="/verification" replace state={state} />
        return <Navigate to={state?.from ?? homeOf(user)} replace />
      }}
    </SessionGate>
  )
}
