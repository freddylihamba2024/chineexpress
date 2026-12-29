import { useMutation } from '@tanstack/react-query'
import { FileText } from 'lucide-react'
import { toApiError } from '@/services/apiError'
import { readFile } from '@/services/request'
import { cn } from '@/utils/cn'
import { formatDateTime } from '@/utils/date'
import { saveBlob } from '@/utils/download'
import type { Message } from '../types'

const extensions: Record<string, string> = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp', 'application/pdf': 'pdf' }

function Attachment({ url, onDark }: { url: string; onDark: boolean }) {
  const id = Number(url.split('/').pop())
  const open = useMutation({
    mutationFn: async () => {
      const blob = await readFile(id)
      saveBlob(blob, `piece-jointe-${id}.${extensions[blob.type] ?? 'bin'}`)
    },
  })

  return (
    <>
      <button
        type="button"
        disabled={open.isPending}
        onClick={() => open.mutate()}
        className={cn(
          'flex min-h-11 items-center gap-gutter-sm rounded font-label text-label-md underline',
          'focus-visible:ring-2 focus-visible:ring-express-orange focus-visible:outline-none',
          onDark ? 'text-gold-accent' : 'text-primary-navy',
        )}
      >
        <FileText className="size-4" aria-hidden="true" />
        Pièce jointe
      </button>
      {open.error && <p role="alert">{toApiError(open.error).message}</p>}
    </>
  )
}

function author({ sender_type, sender_name }: Message, viewer: 'customer' | 'staff'): string {
  if (sender_type === 'customer') return viewer === 'customer' ? 'Vous' : (sender_name ?? 'Client')
  if (!sender_name) return 'Chine Express RDC'
  return viewer === 'staff' ? sender_name : `${sender_name} (équipe)`
}

export function MessageBubble({ message, viewer }: { message: Message; viewer: 'customer' | 'staff' }) {
  const mine = message.sender_type === viewer

  return (
    <li className={cn('max-w-[min(85%,36rem)] rounded-md p-gutter-md', mine ? 'self-end bg-primary-navy text-on-primary-navy' : 'self-start bg-soft-gray')}>
      <p
        className={cn(
          'mb-gutter-xs flex flex-wrap justify-between gap-x-gutter-lg font-label text-label-sm',
          mine ? 'text-primary-navy-container' : 'text-light-on-surface-variant',
        )}
      >
        <span className={cn(mine && viewer === 'staff' && 'text-gold-accent')}>{author(message, viewer)}</span>
        <span className="tabular-nums">{formatDateTime(message.created_at)}</span>
      </p>
      <p className="break-words whitespace-pre-line">{message.message}</p>
      {message.attachment_url && <Attachment url={message.attachment_url} onDark={mine} />}
    </li>
  )
}
