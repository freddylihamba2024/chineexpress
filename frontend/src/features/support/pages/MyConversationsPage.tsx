import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { formatDate } from '@/utils/date'
import { listConversations } from '../api/conversations'
import { conversationStatus } from '../status'

export function MyConversationsPage() {
  usePageMeta({ title: 'Mes messages', noindex: true })
  const page = usePageNumber()
  const { data, error, refetch } = useQuery({
    queryKey: ['/me/conversations', page],
    queryFn: () => listConversations(page),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <div className="mb-gutter-xl flex flex-wrap items-center justify-between gap-gutter-md">
        <h1 className="font-headline text-headline-md text-primary-navy">Mes messages</h1>
        <Link to="/compte/messages/nouveau" className={buttonClass('primary', 'min-h-11')}>Écrire à l’équipe</Link>
      </div>
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title="Aucun message pour le moment">
          <p className="text-light-on-surface-variant">Une question sur une commande ou un devis ? Écrivez-nous.</p>
        </Notice>
      ) : (
        <>
          <ul className="flex flex-col gap-gutter-md">
            {data.rows.map(({ id, subject, status, order_number, last_message, last_sender, unread, updated_at }) => (
              <li
                key={id}
                className="relative grid grid-cols-[1fr_auto] items-center gap-gutter-sm rounded-md border border-border-subtle bg-pure-white p-gutter-lg hover:border-express-orange sm:p-gutter-xl"
              >
                {/* Mobile : date et statut au-dessus du sujet, comme la maquette. */}
                <h2 className="order-3 col-span-2 min-w-0 font-title text-title-md text-primary-navy sm:order-1 sm:col-span-1 sm:text-title-lg">
                  <Link to={`/compte/messages/${id}`} className="break-words after:absolute after:inset-0">{subject ?? 'Message'}</Link>
                </h2>
                <span className="order-2 flex">
                  {unread > 0 ? (
                    <Badge tone="accent">{unread > 1 ? `${unread} nouveaux messages` : 'Nouveau message'}</Badge>
                  ) : (
                    <Badge tone={conversationStatus[status].tone}>{conversationStatus[status].label}</Badge>
                  )}
                </span>
                <p className="order-1 min-w-0 text-body-sm text-light-on-surface-variant tabular-nums sm:order-3 sm:col-span-2">
                  {order_number && <><span className="sr-only sm:not-sr-only">Commande liée : </span>{order_number} · </>}
                  {formatDate(updated_at)}
                </p>
                {last_message && (
                  <p className="order-4 col-span-2 line-clamp-1 break-all">
                    {last_sender === 'customer' ? 'Vous : ' : 'Équipe : '}
                    {last_message}
                  </p>
                )}
              </li>
            ))}
          </ul>
          <Pagination page={page} pages={Math.ceil(data.total / data.perPage)} link={(next) => `/compte/messages?page=${next}`} />
        </>
      )}
    </>
  )
}
