import { Link } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/date'
import { formatUsd, toCents } from '@/utils/money'
import { quoteStatus } from '../status'
import type { QuoteRow } from '../types'

/** Un devis qui attend une réponse ressort par sa bordure et son bouton. */
export function QuoteList({ quotes }: { quotes: QuoteRow[] }) {
  return (
    <ul className="flex flex-col gap-gutter-md">
      {quotes.map((quote) => {
        const waiting = quote.status === 'sent'

        return (
          <li
            key={quote.id}
            className={cn(
              'flex flex-wrap items-center justify-between gap-x-gutter-xl gap-y-gutter-md rounded-md border bg-pure-white p-gutter-lg',
              waiting ? 'border-express-orange ring-1 ring-express-orange' : 'border-border-subtle',
            )}
          >
            <div className="min-w-0 flex-1 basis-52">
              <div className="flex flex-wrap items-center gap-gutter-sm">
                <span className="font-title text-title-md break-words text-primary-navy">{quote.quote_number}</span>
                <Badge tone={quoteStatus[quote.status].tone}>{quoteStatus[quote.status].label}</Badge>
              </div>
              <p className="mt-gutter-xs text-light-on-surface-variant">Demande {quote.inquiry_number}</p>
              {quote.valid_until && <p className="text-light-on-surface-variant">Valable jusqu’au {formatDate(quote.valid_until)}</p>}
            </div>
            <span className="font-title text-title-lg text-primary-navy tabular-nums">{formatUsd(toCents(quote.total_amount))}</span>
            <Link to={`/compte/devis/${quote.id}`} className={buttonClass(waiting ? 'primary' : 'outline', 'min-h-11 w-full sm:w-auto')}>
              {waiting ? 'Consulter et accepter' : 'Voir'}
              <span className="sr-only"> le devis {quote.quote_number}</span>
            </Link>
          </li>
        )
      })}
    </ul>
  )
}
