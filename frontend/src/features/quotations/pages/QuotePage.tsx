import { Link, useParams } from 'react-router'
import { PdfButton } from '@/components/shared/PdfButton'
import { Action } from '@/components/workspace/Action'
import { Columns, Facts, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { quoteStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, put } from '@/services/request'
import { formatDate } from '@/utils/date'
import { formatMoney, toCents } from '@/utils/money'
import { QuoteForm } from '../components/QuoteForm'
import type { StaffQuote } from '../types/staff'

const back = { to: '/admin/devis', label: 'Devis' }
const usd = (amount: string) => formatMoney(amount, 'USD')

function QuoteItems({ quote }: { quote: StaffQuote }) {
  return (
    <Panel title="Articles">
      <ul className="divide-y divide-border-subtle">
        {quote.items.map((item) => (
          <li key={item.id} className="flex flex-wrap justify-between gap-gutter-sm py-gutter-md">
            <div className="min-w-0 break-words">
              <p className="font-title text-title-md">{item.description}</p>
              <p className="text-light-on-surface-variant tabular-nums">
                {item.quantity} × {usd(item.unit_price)}
                {item.supplier_unit_price && ` · coût ${formatMoney(item.supplier_unit_price, item.supplier_currency)} chez ${item.supplier_name}`}
              </p>
            </div>
            <span className="font-title text-title-md tabular-nums">{usd(item.line_total)}</span>
          </li>
        ))}
      </ul>
    </Panel>
  )
}

function EditQuote({ quote }: { quote: StaffQuote }) {
  const known = quote.items.filter(({ supplier_quote_id, supplier_unit_price }) => supplier_quote_id !== null && supplier_unit_price !== null)

  return (
    <Panel title="Modifier le brouillon">
      <QuoteForm
        label="Enregistrer"
        initial={{
          // Un montant égal à la règle reste automatique : il suit les articles.
          service_fee: quote.service_fee === quote.expected_service_fee ? '' : quote.service_fee,
          fee_reason: quote.fee_reason ?? '',
          other_fees: quote.other_fees,
          shipping_estimate: quote.shipping_estimate ?? '',
          estimated_delay_days: String(quote.estimated_delay_days ?? ''),
          valid_until: quote.valid_until?.slice(0, 10) ?? '',
          payment_terms: quote.payment_terms ?? '',
          terms: quote.terms ?? '',
        }}
        items={quote.items.map((item) => ({
          inquiry_item_id: String(item.inquiry_item_id),
          supplier_quote_id: String(item.supplier_quote_id ?? ''),
          description: item.description,
          quantity: String(item.quantity),
          unit_price: item.unit_price,
        }))}
        costs={Object.fromEntries(known.map((item) => [String(item.supplier_quote_id), { price: item.supplier_unit_price!, currency: item.supplier_currency ?? 'USD', supplier: item.supplier_name ?? '' }]))}
        names={Object.fromEntries(quote.items.map((item) => [String(item.inquiry_item_id), item.description]))}
        references={Object.fromEntries(quote.items.flatMap(({ inquiry_item_id, shown_price, requested_quantity }) => (shown_price === null || requested_quantity === null ? [] : [[String(inquiry_item_id), { price: shown_price, quantity: requested_quantity, shown: true }]])))}
        submit={(body) => put<StaffQuote>(`/admin/quotes/${quote.id}`, body)}
      />
    </Panel>
  )
}

export function QuotePage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<StaffQuote> url={`/admin/quotes/${id}`} title={({ quote_number }) => quote_number} back={back}>
      {(quote) => {
        const draft = quote.status === 'draft'
        const lowFee = quote.expected_service_fee !== null && toCents(quote.service_fee) < toCents(quote.expected_service_fee)
        const lowPrices = draft ? quote.items.filter(({ unit_price, shown_price }) => shown_price !== null && toCents(unit_price) < toCents(shown_price)) : []
        const small = quote.order_minimum !== null && toCents(quote.merchandise_subtotal) < toCents(quote.order_minimum)
        const reduced = small || lowFee || lowPrices.length > 0
        const maySend = !reduced || can('quotes.discount')
        return (
          <>
            <PageHead
              title={quote.quote_number}
              back={back}
              badge={<StatusBadge of={quoteStatuses} value={quote.status} />}
              meta={<>{quote.customer_name} · <Link to={`/admin/demandes/${quote.inquiry_id}`} className="underline">Demande {quote.inquiry_number}</Link>{quote.order_id && <> · <Link to={`/admin/commandes/${quote.order_id}`} className="underline">Voir la commande</Link></>}</>}
            >
              {!draft && <PdfButton url={`/admin/quotes/${quote.id}/pdf`} name={`devis-${quote.quote_number}`}>Devis en PDF</PdfButton>}
            </PageHead>
            <Columns
              aside={
                <>
                  <Panel title="Montants">
                    <Facts
                      rows={[
                        ['Marchandise', usd(quote.merchandise_subtotal)],
                        ['Frais de service', usd(quote.service_fee)],
                        ['Motif', quote.fee_reason],
                        ['Autres frais', usd(quote.other_fees)],
                        ['Total hors transport', <strong key="total">{usd(quote.total_amount)}</strong>],
                        ['Transport estimé, à part', quote.shipping_estimate && usd(quote.shipping_estimate)],
                        ['Délai estimé', quote.estimated_delay_days && `${quote.estimated_delay_days} jours`],
                        ['Valable jusqu’au', quote.valid_until && formatDate(quote.valid_until)],
                      ]}
                    />
                  </Panel>
                  {can('quotes.validate') && (draft || quote.status === 'sent') && (
                    <Panel title="Actions" {...(draft && { help: 'Enregistrez vos modifications avant d’envoyer.' })}>
                      <div className="flex flex-col gap-gutter-sm">
                        {reduced && (
                          <div className="rounded bg-soft-gray p-gutter-md break-words">
                            {small && <p>Marchandise : {usd(quote.merchandise_subtotal)}, sous le minimum de {usd(quote.order_minimum!)}</p>}
                            {lowFee && <p>Frais de service : {usd(quote.service_fee)} au lieu de {usd(quote.expected_service_fee!)}</p>}
                            {lowPrices.map((item) => <p key={item.id}>{item.description} : {usd(item.unit_price)} au lieu de {usd(item.shown_price!)}</p>)}
                            {!maySend && <p className="mt-gutter-xs font-semibold">Un super administrateur doit envoyer ce devis.</p>}
                          </div>
                        )}
                        {draft && maySend && <Action open="Envoyer au client" openVariant="primary" question={`Envoyer ce devis de ${usd(quote.total_amount)} à ${quote.customer_name} ? Il ne sera plus modifiable.`} label="Oui, envoyer" variant="primary" submit={() => post(`/admin/quotes/${quote.id}/send`)} />}
                        <Action open="Retirer" question="Retirer ce devis ? Le client ne pourra plus l’accepter." label="Oui, retirer" variant="danger" submit={() => post(`/admin/quotes/${quote.id}/withdraw`)} />
                      </div>
                    </Panel>
                  )}
                </>
              }
            >
              {draft && can('quotes.update') ? <EditQuote quote={quote} /> : (
                <>
                  <QuoteItems quote={quote} />
                  {(quote.payment_terms || quote.terms) && <Panel title="Conditions"><p className="break-words whitespace-pre-line">{[quote.payment_terms, quote.terms].filter(Boolean).join('\n\n')}</p></Panel>}
                </>
              )}
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
