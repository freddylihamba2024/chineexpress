import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { Action } from '@/components/workspace/Action'
import { Columns, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { conversationStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { put } from '@/services/request'
import { staffQuery } from '@/services/staff'
import { threadQuery } from '../api/conversations'
import { ThreadView } from '../components/ThreadView'
import type { StaffConversation, StaffThread } from '../types'

const back = { to: '/admin/messages', label: 'Messages' }

function Follow({ conversation }: { conversation: StaffConversation }) {
  const { data: agents } = useQuery(staffQuery('support.reply'))
  const url = `/admin/conversations/${conversation.id}`
  const closed = conversation.status === 'closed'
  if (!agents) return <p role="status">Chargement…</p>

  return (
    <div className="flex flex-col gap-gutter-lg">
      <RecordForm
        label="Confier"
        fields={[{ name: 'assigned_to', label: 'Responsable', type: 'select', wide: true, options: agents }]}
        initial={{ assigned_to: String(conversation.assigned_to ?? '') }}
        submit={(body) => put(`${url}/assignment`, body)}
      />
      <Action
        open={closed ? 'Rouvrir la conversation' : 'Clore la conversation'}
        question={closed ? 'Elle reviendra dans les messages à répondre.' : 'Un nouveau message du client la rouvrira.'}
        label={closed ? 'Oui, rouvrir' : 'Oui, clore'}
        submit={() => put(`${url}/status`, { status: closed ? 'open' : 'closed' })}
      />
    </div>
  )
}

export function ConversationPage() {
  const id = Number(useParams().id)
  const can = useCan()
  const { data: thread, error, refetch } = useQuery(threadQuery<StaffThread>('/admin/conversations', id))
  usePageMeta({ title: thread?.conversation.subject ?? 'Conversation', noindex: true })

  if (!thread) return <PageState error={error} onRetry={refetch} back={back} />

  const { conversation } = thread
  const canReply = can('support.reply')

  return (
    <>
      <PageHead title={conversation.subject ?? 'Message'} back={back} badge={<StatusBadge of={conversationStatuses} value={conversation.status} />} />
      <Columns aside={canReply && <Panel title="Suivi"><Follow conversation={conversation} /></Panel>}>
        <ThreadView
          key={id}
          thread={thread}
          api="/admin/conversations"
          viewer="staff"
          canReply={canReply}
          heading={
            <>
              {can('customers.view') ? <Link to={`/admin/clients/${conversation.customer_id}`} className="font-title text-title-md text-primary-navy underline">{conversation.customer_name}</Link> : <span className="font-title text-title-md">{conversation.customer_name}</span>}
              {conversation.order_id && can('orders.view') && <Link to={`/admin/commandes/${conversation.order_id}`} className="text-express-orange-text underline">Commande {conversation.order_number}</Link>}
            </>
          }
        />
      </Columns>
    </>
  )
}
