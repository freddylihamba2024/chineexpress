import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { Badge } from '@/components/ui/Badge'
import { usePageMeta } from '@/hooks/usePageMeta'
import { threadQuery } from '../api/conversations'
import { ThreadView } from '../components/ThreadView'
import { conversationStatus } from '../status'
import type { Thread } from '../types'

export function MyConversationPage() {
  const id = Number(useParams().id)
  const { data: thread, error, refetch } = useQuery(threadQuery<Thread>('/me/conversations', id))
  usePageMeta({ title: thread?.conversation.subject ?? 'Conversation', noindex: true })

  if (!thread) return <PageState error={error} onRetry={refetch} back={{ to: '/compte/messages', label: 'Mes messages' }} />

  const { conversation } = thread
  const status = conversationStatus[conversation.status]

  return (
    <div className="flex flex-col gap-gutter-md">
      <Link to="/compte/messages" className="self-start text-express-orange-text hover:underline">Mes messages</Link>
      <ThreadView
        key={id}
        thread={thread}
        api="/me/conversations"
        viewer="customer"
        heading={
          <>
            <div className="min-w-0">
              <h1 className="font-headline text-headline-sm break-words text-primary-navy">{conversation.subject ?? 'Message'}</h1>
              {conversation.order_id && (
                <Link to={`/compte/commandes/${conversation.order_id}`} className="font-label text-label-lg text-express-orange-text hover:underline">
                  Voir la commande {conversation.order_number}
                </Link>
              )}
            </div>
            <Badge tone={status.tone}>{status.label}</Badge>
          </>
        }
      />
    </div>
  )
}
