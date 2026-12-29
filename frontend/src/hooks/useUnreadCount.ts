import { useQuery } from '@tanstack/react-query'
import { useSession } from '@/features/auth/hooks/useSession'
import { get } from '@/services/request'

/** Notifications non lues ; 0 pour un visiteur. */
export function useUnreadCount(): number {
  const { data: user } = useSession()
  const { data } = useQuery({
    queryKey: ['me', 'unread'],
    queryFn: () => get<{ unread: number }>('/me/notifications/unread-count'),
    enabled: Boolean(user),
    refetchInterval: 60_000,
  })
  return user ? (data?.unread ?? 0) : 0
}
