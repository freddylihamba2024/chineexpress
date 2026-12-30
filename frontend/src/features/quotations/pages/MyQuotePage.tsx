import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { PageState } from '@/components/shared/PageState'
import { PdfButton } from '@/components/shared/PdfButton'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDate } from '@/utils/date'
import { formatUsd, toCents } from '@/utils/money'
import { getQuote } from '../api/quotations'
import { QuoteAnswer, type Answer } from '../components/QuoteAnswer'
import { quoteStatus } from '../status'
import type { Quote } from '../types'

const usd = (amount: string) => formatUsd(toCents(amount))

function Totals({ quote }: { quote: Quote }) {
  const rows = [
    ['Marchandise', quote.merchandise_subtotal],
    ['Frais de service', quote.service_fee],
    ...(toCents(quote.other_fees) > 0 ? [['Autres frais', quote.other_fees]] : []),
  ] as [string, string][]

  return (
    <Card className="p-gutter-xl">
      <h2 className="font-headline text-headline-sm text-primary-navy">Récapitulatif</h2>
      <dl className="mt-gutter-lg flex flex-col gap-gutter-md tabular-nums">
        {rows.map(([label, amount]) => (
          <div key={label} className="flex justify-between gap-gutter-lg"><dt>{label}</dt><dd>{usd(amount)}</dd></div>
        ))}
        <div className="flex justify-between gap-gutter-lg border-t border-border-subtle pt-gutter-md font-title text-title-lg text-primary-navy">
          <dt>Total à payer</dt>
          <dd>{usd(quote.total_amount)}</dd>
        </div>
      </dl>
      {/* Règle métier : le transport n'entre jamais dans le total. */}
      <div className="mt-gutter-lg rounded bg-soft-gray p-gutter-md">
        <p className="flex justify-between gap-gutter-lg font-semibold">
          <span>Transport, payé séparément</span>
          <span className="tabular-nums">{quote.shipping_estimate === null ? 'À estimer' : `environ ${usd(quote.shipping_estimate)}`}</span>
        </p>
        <p className="mt-gutter-xs text-light-on-surface-variant">Montant fixé après la pesée ou la mesure de la marchandise.</p>
      </div>
    </Card>
  )
}

function Details({ quote }: { quote: Quote }) {
  const [answer, setAnswer] = useState<Answer | null>(null)
  const status = quoteStatus[quote.status]
  const conditions = [
    ['Délai estimé', quote.estimated_delay_days === null ? null : `${quote.estimated_delay_days} jours`],
    ['Paiement', quote.payment_terms],
    ['Conditions', quote.terms],
  ].filter((row): row is [string, string] => Boolean(row[1]))

  return (
    <div className="flex flex-col gap-gutter-xl">
      <div>
        <Link to="/compte/devis" className="text-express-orange-text hover:underline">Mes devis</Link>
        <div className="mt-gutter-sm flex flex-wrap items-center gap-gutter-md">
          <h1 className="font-headline text-headline-md text-primary-navy">{quote.quote_number}</h1>
          <Badge tone={status.tone}>{status.label}</Badge>
        </div>
        <p className="mt-gutter-xs text-light-on-surface-variant">
          {quote.status === 'sent' && quote.valid_until ? `Valable jusqu’au ${formatDate(quote.valid_until)}.` : status.text}{' '}
          <Link to={`/compte/demandes/${quote.inquiry_id}`} className="underline">Demande {quote.inquiry_number}</Link>
        </p>
      </div>

      <div role="status" className={answer ? undefined : 'sr-only'}>
        {answer && (
          <div className="rounded-md bg-success-container p-gutter-xl text-on-success-container">
            <p className="font-title text-title-lg">{answer.title}</p>
            <p className="mt-gutter-xs">{answer.text}</p>
            {answer.link && <Link to={answer.link.to} className={buttonClass('secondary', 'mt-gutter-lg min-h-11')}>{answer.link.label}</Link>}
          </div>
        )}
      </div>

      <div className="grid items-start gap-gutter-xl xl:grid-cols-[1fr_380px]">
        <div className="flex min-w-0 flex-col gap-gutter-xl">
          <Card className="p-gutter-xl">
            <h2 className="font-headline text-headline-sm text-primary-navy">Articles</h2>
            <ul className="divide-y divide-border-subtle">
              {quote.items.map(({ id, description, quantity, unit_price, line_total }) => (
                <li key={id} className="flex justify-between gap-gutter-lg py-gutter-lg">
                  <span className="min-w-0 break-words">
                    <span className="block font-title text-title-md">{description}</span>
                    <span className="text-light-on-surface-variant tabular-nums">{quantity} × {usd(unit_price)}</span>
                  </span>
                  <span className="shrink-0 font-title text-title-md tabular-nums">{usd(line_total)}</span>
                </li>
              ))}
            </ul>
          </Card>
          {conditions.length > 0 && (
            <Card className="p-gutter-xl">
              <dl className="flex flex-col gap-gutter-lg">
                {conditions.map(([label, text]) => (
                  <div key={label}>
                    <dt className="font-label text-label-lg text-primary-navy">{label}</dt>
                    <dd className="break-words whitespace-pre-line">{text}</dd>
                  </div>
                ))}
              </dl>
            </Card>
          )}
        </div>
        <div className="flex min-w-0 flex-col gap-gutter-xl">
          <Totals quote={quote} />
          <PdfButton url={`/me/quotes/${quote.id}/pdf`} name={`devis-${quote.quote_number}`}>Télécharger le devis en PDF</PdfButton>
          {quote.status === 'sent' && !answer && <QuoteAnswer quote={quote} onAnswered={setAnswer} />}
        </div>
      </div>
    </div>
  )
}

export function MyQuotePage() {
  const id = Number(useParams().id)
  const { data: quote, error, refetch } = useQuery({ queryKey: ['me', 'quote', id], queryFn: () => getQuote(id) })
  usePageMeta({ title: quote ? `Devis ${quote.quote_number}` : 'Devis', noindex: true })

  if (!quote) return <PageState error={error} onRetry={refetch} back={{ to: '/compte/devis', label: 'Mes devis' }} />

  return <Details key={quote.id} quote={quote} />
}
