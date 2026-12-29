import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { FilesCard } from '@/components/shared/FilesCard'
import { buttonClass } from '@/components/ui/buttonClass'
import { Action } from '@/components/workspace/Action'
import { AddressText, Columns, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { inquiryStatuses, statusOptions } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { put } from '@/services/request'
import { searchSuppliers, staffQuery } from '@/services/staff'
import { formatDateTime } from '@/utils/date'
import { InquiryItems } from '../components/InquiryItems'
import { InquiryQuotes } from '../components/InquiryQuotes'
import { SupplierQuotes } from '../components/SupplierQuotes'
import { isOpen } from '../status'
import type { InquiryStatus } from '../types'
import type { StaffInquiry, SupplierQuote } from '../types/staff'

const back = { to: '/admin/demandes', label: 'Demandes' }

function Assignment({ inquiry }: { inquiry: StaffInquiry }) {
  const { data: agents } = useQuery(staffQuery('inquiries.update'))
  const { data: partners } = useQuery(staffQuery('supplier_quotes.create'))
  if (!agents || !partners) return <p role="status">Chargement…</p>

  return (
    <RecordForm
      label="Confier"
      fields={[
        { name: 'assigned_to', label: 'Responsable', type: 'select', wide: true, options: agents },
        { name: 'partner_id', label: 'Recherche en Chine', type: 'select', wide: true, options: partners },
      ]}
      initial={{ assigned_to: String(inquiry.assigned_to ?? ''), partner_id: String(inquiry.partner_id ?? '') }}
      submit={(body) => put(`/admin/inquiries/${inquiry.id}/assignment`, body)}
    />
  )
}

function Decide({ quote }: { quote: SupplierQuote }) {
  const set = (status: string) => () => put(`/admin/supplier-quotes/${quote.id}/status`, { status })

  return (
    <>
      {quote.status !== 'selected' && <Action open="Retenir" openVariant={quote.status === 'rejected' ? 'outline' : 'secondary'} question={`Retenir ${quote.supplier_name} pour cet article ?`} label="Oui, retenir" submit={set('selected')} />}
      {quote.status !== 'rejected' && <Action open="Écarter" question="Écarter cette proposition ?" label="Oui, écarter" submit={set('rejected')} />}
    </>
  )
}

export function InquiryPage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<StaffInquiry> url={`/admin/inquiries/${id}`} title={({ inquiry_number }) => inquiry_number} back={back}>
      {(inquiry) => {
        const open = isOpen(inquiry.status as InquiryStatus)
        return (
          <>
            <PageHead
              title={`Demande ${inquiry.inquiry_number}`}
              back={back}
              badge={<StatusBadge of={inquiryStatuses} value={inquiry.status} />}
              meta={<>{can('customers.view') ? <Link to={`/admin/clients/${inquiry.customer_id}`} className="underline">{inquiry.customer_name}</Link> : inquiry.customer_name} · Reçue le {formatDateTime(inquiry.submitted_at)}{inquiry.title && ` · ${inquiry.title}`}</>}
            >
              {open && can('quotes.create') && <Link to={`/admin/devis/nouveau?demande=${inquiry.id}`} className={buttonClass('primary', 'min-h-11')}>Préparer un devis</Link>}
            </PageHead>
            <Columns
              aside={
                <>
                  {open && can('inquiries.update') && (
                    <>
                      <Panel title="Suivi"><Assignment inquiry={inquiry} /></Panel>
                      <Panel title="Étape">
                        <RecordForm
                          label="Enregistrer l’étape"
                          variant="outline"
                          fields={[
                            { name: 'status', label: 'Nouvelle étape', type: 'select', required: true, wide: true, options: statusOptions(inquiryStatuses, ['under_review', 'supplier_search', 'rejected', 'cancelled']) },
                            { name: 'reason', label: 'Motif envoyé au client si vous fermez', type: 'textarea' },
                          ]}
                          submit={(body) => put(`/admin/inquiries/${inquiry.id}/status`, body)}
                        />
                      </Panel>
                    </>
                  )}
                  <Panel title="Destination"><AddressText address={inquiry.destination_address} /></Panel>
                </>
              }
            >
              <InquiryItems items={inquiry.items} message={inquiry.message} />
              {can('quotes.view') && <InquiryQuotes inquiryId={inquiry.id} />}
              {inquiry.supplier_quotes && (
                <SupplierQuotes
                  api="/admin"
                  inquiryId={inquiry.id}
                  items={inquiry.items}
                  quotes={inquiry.supplier_quotes}
                  searchSuppliers={searchSuppliers}
                  canPropose={open && can('supplier_quotes.create') && can('suppliers.view')}
                  decide={(quote) => open && can('supplier_quotes.validate') && <Decide quote={quote} />}
                />
              )}
              <FilesCard title="Fichiers du client" files={inquiry.files} />
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
