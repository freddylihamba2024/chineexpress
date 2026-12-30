import { useNavigate, useSearchParams } from 'react-router'
import { PageHead, Panel } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { post } from '@/services/request'
import { QuoteForm } from '../components/QuoteForm'
import type { StaffInquiry, StaffQuote } from '../types/staff'

export function NewQuotePage() {
  const id = useSearchParams()[0].get('demande') ?? ''
  const navigate = useNavigate()
  const back = { to: /^\d+$/.test(id) ? `/admin/demandes/${id}` : '/admin/demandes', label: 'Retour à la demande' }

  return (
    <RecordView<StaffInquiry> url={`/admin/inquiries/${Number(id) || 0}`} title={({ inquiry_number }) => `Devis pour ${inquiry_number}`} back={back}>
      {(inquiry) => {
        const selected = (inquiry.supplier_quotes ?? []).filter(({ status }) => status === 'selected')
        return (
          <>
            <PageHead title={`Devis pour ${inquiry.inquiry_number}`} back={back} meta={inquiry.customer_name} />
            <Panel title="Contenu du devis">
              <QuoteForm
                label="Enregistrer le brouillon"
                initial={{}}
                items={inquiry.items.map((item) => ({
                  inquiry_item_id: String(item.id),
                  supplier_quote_id: String(selected.find(({ inquiry_item_id }) => inquiry_item_id === item.id)?.id ?? ''),
                  description: item.product_name,
                  quantity: String(item.quantity),
                  unit_price: item.shown_price ?? item.catalog_price ?? '',
                }))}
                costs={Object.fromEntries(selected.map((quote) => [String(quote.id), { price: quote.unit_price, currency: quote.currency_code, supplier: quote.supplier_name }]))}
                names={Object.fromEntries(inquiry.items.map((item) => [String(item.id), item.product_name]))}
                references={Object.fromEntries(inquiry.items.flatMap(({ id, quantity, shown_price, catalog_price }) => {
                  const price = shown_price ?? catalog_price
                  return price === null ? [] : [[String(id), { price, quantity, shown: shown_price !== null }]]
                }))}
                submit={(body) => post<StaffQuote>('/admin/quotes', { ...body, inquiry_id: inquiry.id })}
                onDone={(quote) => navigate(`/admin/devis/${quote.id}`)}
              />
            </Panel>
          </>
        )
      }}
    </RecordView>
  )
}
