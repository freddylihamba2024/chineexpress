import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation, useSearchParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { ListHead } from '@/components/workspace/ListHead'
import { homeOf } from '@/features/auth/home'
import { useSession } from '@/features/auth/hooks/useSession'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { useUnreadCount } from '@/hooks/useUnreadCount'
import { toApiError } from '@/services/apiError'
import { cn } from '@/utils/cn'
import { formatDateTime } from '@/utils/date'
import { listNotifications, markAllRead, markRead } from '../api/notifications'
import { targetName, targetUrl } from '../target'

export function NotificationsPage() {
  usePageMeta({ title: 'Notifications', noindex: true })
  const client = useQueryClient()
  const page = usePageNumber()
  const { pathname } = useLocation()
  const { data: user } = useSession()
  const unreadOnly = useSearchParams()[0].get('non-lues') === '1'
  const unread = useUnreadCount()
  /** Équipe et partenaire : même présentation que les autres listes de leur espace. */
  const isTeam = !pathname.startsWith('/compte')
  const { data, error, refetch } = useQuery({
    queryKey: ['me', 'notifications', { page, unreadOnly }],
    queryFn: () => listNotifications(page, unreadOnly),
    placeholderData: keepPreviousData,
  })
  const read = useMutation({
    mutationFn: (id: number | 'all') => (id === 'all' ? markAllRead() : markRead(id)),
    onSuccess: () =>
      Promise.all([client.invalidateQueries({ queryKey: ['me', 'notifications'] }), client.invalidateQueries({ queryKey: ['me', 'unread'] })]),
  })

  const filters = (
    <nav aria-label="Filtrer" className="order-last grid w-full grid-cols-2 gap-gutter-sm md:order-none md:flex md:w-auto">
      {[
        { to: pathname, label: 'Toutes', active: !unreadOnly },
        { to: `${pathname}?non-lues=1`, label: 'Non lues', active: unreadOnly },
      ].map(({ to, label, active }) => (
        <Link key={to} to={to} aria-current={active ? 'page' : undefined} className={buttonClass(active ? 'secondary' : 'outline', 'min-h-11')}>{label}</Link>
      ))}
    </nav>
  )
  const markAll = unread > 0 && (
    <Button variant="outline" className="min-h-11 text-express-orange-text" disabled={read.isPending} onClick={() => read.mutate('all')}>
      Tout marquer comme lu
    </Button>
  )

  return (
    <>
      {isTeam ? (
        <ListHead title="Notifications" help={unread > 0 ? `${unread} non lue${unread > 1 ? 's' : ''}` : undefined} actions={markAll}>{filters}</ListHead>
      ) : (
        // Mobile : titre et « Tout marquer » sur une ligne, filtres dessous.
        <div className="mb-gutter-lg flex flex-wrap items-center gap-gutter-sm">
          <h1 className="mr-auto font-headline text-headline-md text-primary-navy">Notifications</h1>
          {filters}
          {markAll}
        </div>
      )}
      {read.error && <FormAlert>{toApiError(read.error).message}</FormAlert>}
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title={unreadOnly ? 'Vous avez tout lu' : 'Aucune notification pour le moment'} />
      ) : (
        <>
          <ul className="divide-y divide-border-subtle rounded-md border border-border-subtle bg-pure-white">
            {data.rows.map(({ id, title, body, target, read_at, created_at }) => {
              const url = user ? targetUrl(target, homeOf(user)) : null
              const kind = isTeam && targetName(target)
              const isUnread = read_at === null
              const markOne = () => isUnread && read.mutate(id)
              const heading = cn('text-left font-title text-title-md after:absolute after:inset-0', isUnread ? 'text-primary-navy' : 'text-dark-text')

              return (
                <li key={id} className="relative flex gap-gutter-md p-gutter-lg hover:bg-soft-gray sm:p-gutter-xl">
                  <span className={cn('mt-1.5 size-2.5 shrink-0 rounded-full', isUnread && 'bg-express-orange')} aria-hidden="true" />
                  <div className="flex min-w-0 grow flex-col gap-gutter-xs sm:flex-row sm:justify-between sm:gap-gutter-lg">
                    <div className="min-w-0">
                      {url ? (
                        <Link to={url} onClick={markOne} className={heading}>{title}</Link>
                      ) : isUnread ? (
                        <button type="button" onClick={markOne} className={heading}>{title}</button>
                      ) : (
                        <p className="font-title text-title-md text-dark-text">{title}</p>
                      )}
                      {isUnread && <span className="sr-only"> (non lue)</span>}
                      <p className="break-words text-light-on-surface-variant">{body}</p>
                    </div>
                    <div className="flex shrink-0 items-center gap-gutter-md sm:items-start">
                      {kind && <Badge>{kind}</Badge>}
                      <p className="text-body-sm text-light-on-surface-variant tabular-nums">{formatDateTime(created_at)}</p>
                    </div>
                  </div>
                </li>
              )
            })}
          </ul>
          <Pagination
            boxed={isTeam}
            page={page}
            pages={Math.ceil(data.total / data.perPage)}
            link={(next) => `${pathname}?${unreadOnly ? 'non-lues=1&' : ''}page=${next}`}
          />
        </>
      )}
    </>
  )
}
