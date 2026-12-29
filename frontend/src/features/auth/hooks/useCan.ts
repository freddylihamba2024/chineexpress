import { useSession } from './useSession'

/** Confort d'affichage seulement : l'API vérifie elle-même chaque permission. */
export function useCan(): (permission: string) => boolean {
  const { data: user } = useSession()
  return (permission) => user?.permissions.includes(permission) ?? false
}
