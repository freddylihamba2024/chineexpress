import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { BackLink } from '@/components/shared/BackLink'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { FilesCard } from '@/components/shared/FilesCard'
import { PageState } from '@/components/shared/PageState'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { formatDate } from '@/utils/date'
import { attachFile, cancelInquiry, getInquiry, listQuotes } from '../api/quotations'
import { QuoteList } from '../components/QuoteList'
import { inquiryStatus, isOpen } from '../status'

export function MyInquiryPage() {
  const id = Number(useParams().id)
  const client = useQueryClient()
  const { data: inquiry, error, refetch } = useQuery({ queryKey: ['me', 'inquiry', id], queryFn: () => getInquiry(id) })
  const { data: quotes } = useQuery({ queryKey: ['me', 'quotes', { inquiry: id }], queryFn: () => listQuotes({ inquiry_id: id }) })
  usePageMeta({ title: inquiry ? `Demande ${inquiry.inquiry_number}` : 'Demande', noindex: true })

  if (!inquiry) return <PageState error={error} onRetry={refetch} back={{ to: '/compte/demandes', label: 'Mes demandes' }} />

  const status = inquiryStatus[inquiry.status]

  async function attach(file: File) {
    await attachFile(id, file)
    await client.invalidateQueries({ queryKey: ['me', 'inquiry', id] })
  }

  return (
    <div className="flex flex-col gap-gutter-xl">
      <div>
        <BackLink to="/compte/demandes">Mes demandes</BackLink>
        <Card className="mt-gutter-xs p-gutter-lg sm:p-gutter-xl">
          <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
            <h1 className="font-headline text-headline-md break-words text-primary-navy">Demande {inquiry.inquiry_number}</h1>
            <Badge tone={status.tone}>{status.label}</Badge>
          </div>
          <p className="mt-gutter-xs text-light-on-surface-variant">Envoyée le {formatDate(inquiry.submitted_at)}</p>
          <p className="mt-gutter-sm">{status.text}</p>
        </Card>
      </div>

      {quotes && quotes.rows.length > 0 && (
        <Card className="p-gutter-lg sm:p-gutter-xl">
          <h2 className="mb-gutter-md font-title text-title-lg text-primary-navy">Devis</h2>
          <QuoteList quotes={quotes.rows} />
        </Card>
      )}

      <Card className="p-gutter-lg sm:p-gutter-xl">
        <h2 className="font-title text-title-lg text-primary-navy">Articles demandés</h2>
        <ul className="divide-y divide-border-subtle">
          {inquiry.items.map((item) => (
            <li key={item.id} className="flex gap-gutter-lg py-gutter-lg">
              <div className="w-16 shrink-0"><ProductImage url={item.image_url} alt="" className="rounded" /></div>
              <div className="min-w-0 flex-1 break-words">
                <p className="font-title text-title-md">
                  {item.product_slug ? <Link to={`/produits/${item.product_slug}`} className="hover:underline">{item.product_name}</Link> : item.product_name}
                </p>
                {item.reference_url && (
                  <a href={item.reference_url} target="_blank" rel="noreferrer" className="line-clamp-1 break-all text-express-orange-text hover:underline">{item.reference_url}</a>
                )}
                {item.note && <p className="whitespace-pre-line text-light-on-surface-variant">Note : {item.note}</p>}
              </div>
              <span className="shrink-0 self-center font-label text-label-lg text-primary-navy tabular-nums">{item.quantity} pièce{item.quantity > 1 && 's'}</span>
            </li>
          ))}
        </ul>
        {inquiry.message && (
          <div className="rounded-md bg-soft-gray p-gutter-md">
            <h3 className="font-label text-label-lg text-primary-navy">Votre message</h3>
            <p className="mt-gutter-xs break-words whitespace-pre-line">{inquiry.message}</p>
          </div>
        )}
      </Card>

      <FilesCard title="Photos et documents" files={inquiry.files} onAttach={isOpen(inquiry.status) ? attach : undefined} />
      {isOpen(inquiry.status) && (
        <ConfirmAction label="Annuler ma demande" question="Annuler définitivement cette demande ?" confirm="Oui, annuler" action={() => cancelInquiry(id)} />
      )}
    </div>
  )
}
