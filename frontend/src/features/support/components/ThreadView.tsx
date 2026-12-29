import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState, type ReactNode } from 'react'
import { FilePicker } from '@/components/forms/FilePicker'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextArea } from '@/components/forms/TextArea'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'
import { get, postForm } from '@/services/request'
import type { Message, Thread } from '../types'
import { MessageBubble } from './MessageBubble'

interface Viewer {
  api: '/me/conversations' | '/admin/conversations'
  viewer: 'customer' | 'staff'
}

const PAGE = 50

/** Réunit deux pages ; l'actualisation peut décaler la page récente. */
function merge(older: Message[], recent: Message[]): Message[] {
  return [...new Map([...older, ...recent].map((message) => [message.id, message])).values()].sort((a, b) => a.id - b.id)
}

function Reply({ id, api, viewer }: { id: number } & Viewer) {
  const client = useQueryClient()
  const [text, setText] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const send = useMutation({
    mutationFn: () => postForm<Thread>(`${api}/${id}/messages`, { message: text.trim() }, file),
    onSuccess: (thread) => {
      client.setQueryData([`${api}/${id}`], thread)
      void client.invalidateQueries({ queryKey: [api] })
      setText('')
      setFile(null)
    },
  })
  const error = send.error && toApiError(send.error)

  return (
    <form
      className="flex flex-col gap-gutter-md rounded-b-md border-t border-border-subtle bg-soft-gray p-gutter-lg sm:p-gutter-xl"
      onSubmit={(event) => {
        event.preventDefault()
        send.mutate()
      }}
    >
      {error && <FormAlert>{Object.values(error.fields)[0] ?? error.message}</FormAlert>}
      <TextArea label={viewer === 'customer' ? 'Votre message' : 'Réponse au client'} hideLabel={viewer === 'customer'} placeholder={viewer === 'customer' ? 'Écrivez votre message à l’équipe…' : 'Écrivez votre réponse au client…'} rows={3} maxLength={5000} value={text} onChange={({ target }) => setText(target.value)} />
      <div className="flex flex-wrap items-start justify-between gap-gutter-md">
        <FilePicker label="Joindre un fichier" file={file} onChange={setFile} disabled={send.isPending} />
        <Button type="submit" className="min-h-11" disabled={send.isPending || text.trim() === ''}>{send.isPending ? 'Envoi…' : 'Envoyer'}</Button>
      </div>
    </form>
  )
}

interface ThreadViewProps extends Viewer {
  thread: Thread
  /** Faux : lecture seule. */
  canReply?: boolean
  /** Lien vers la commande, statut… */
  heading: ReactNode
}

export function ThreadView({ thread, api, viewer, canReply = true, heading }: ThreadViewProps) {
  const { conversation } = thread
  const client = useQueryClient()
  const [older, setOlder] = useState<Message[]>([])
  const [complete, setComplete] = useState(thread.messages.length < PAGE)
  const messages = merge(older, thread.messages)
  const lastId = messages.at(-1)?.id

  const loadOlder = useMutation({
    mutationFn: () => get<Thread>(`${api}/${conversation.id}`, { before: messages[0]!.id }),
    onSuccess: ({ messages: page }) => {
      setOlder(merge(page, messages))
      setComplete(page.length < PAGE)
    },
  })

  // Lire la conversation marque ses messages comme lus : la liste doit le refléter.
  useEffect(() => {
    void client.invalidateQueries({ queryKey: [api] })
  }, [client, api, lastId])

  const more = !complete && (
    <Button variant="outline" className="min-h-11 self-center" disabled={loadOlder.isPending} onClick={() => loadOlder.mutate()}>Messages plus anciens</Button>
  )

  return (
    <Card className="p-0">
      <div className="flex flex-wrap items-center justify-between gap-gutter-md border-b border-border-subtle p-gutter-lg sm:p-gutter-xl">{heading}{viewer === 'staff' && more}</div>
      <div className="flex flex-col gap-gutter-lg p-gutter-lg sm:p-gutter-xl">
        {viewer === 'customer' && more}
        {loadOlder.error && <FormAlert>{toApiError(loadOlder.error).message}</FormAlert>}
        <ol aria-live="polite" className="flex flex-col gap-gutter-lg">
          {messages.map((message) => <MessageBubble key={message.id} message={message} viewer={viewer} />)}
        </ol>
      </div>
      {canReply && <Reply id={conversation.id} api={api} viewer={viewer} />}
    </Card>
  )
}
