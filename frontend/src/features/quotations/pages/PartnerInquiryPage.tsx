import { useParams } from 'react-router'
import { FilesCard } from '@/components/shared/FilesCard'
import { Action } from '@/components/workspace/Action'
import { PageHead, StatusBadge } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { contactList, supplierFields } from '@/components/workspace/supplierFields'
import { inquiryStatuses, type Option } from '@/constants/statuses'
import { get, post } from '@/services/request'
import type { Named } from '@/services/staff'
import { formatDate } from '@/utils/date'
import { InquiryItems } from '../components/InquiryItems'
import { SupplierQuotes } from '../components/SupplierQuotes'
import { isOpen } from '../status'
import type { InquiryStatus } from '../types'
import type { PartnerInquiry } from '../types/staff'

const back = { to: '/partenaire/demandes', label: 'Demandes' }
const searchSuppliers = async (search: string) => (await get<Named[]>('/partner/suppliers', { search })).map(({ id, name }): Option => [String(id), name])

export function PartnerInquiryPage() {
  const { id } = useParams()

  return (
    <RecordView<PartnerInquiry> url={`/partner/inquiries/${id}`} title={({ inquiry_number }) => inquiry_number} back={back}>
      {(inquiry) => {
        const open = isOpen(inquiry.status as InquiryStatus)
        return (
          <div className="flex flex-col gap-gutter-lg">
            <PageHead title={inquiry.inquiry_number} back={back} badge={<StatusBadge of={inquiryStatuses} value={inquiry.status} />} meta={`Reçue le ${formatDate(inquiry.submitted_at)}`} />
            <InquiryItems items={inquiry.items} />
            <FilesCard title="Fichiers joints" files={inquiry.files} />
            <SupplierQuotes api="/partner" inquiryId={inquiry.id} items={inquiry.items} quotes={inquiry.supplier_quotes} searchSuppliers={searchSuppliers} canPropose={open}>
              {open && (
                <>
                  <Action open="Nouveau fournisseur" question="Il sera vérifié par l’équipe en RDC." label="Ajouter le fournisseur" fields={supplierFields} lists={[contactList]} submit={(body) => post('/partner/suppliers', body)} />
                  <Action open="Signaler une difficulté" label="Envoyer" fields={[{ name: 'message', label: 'Expliquez le problème', type: 'textarea', required: true }]} submit={(body) => post(`/partner/inquiries/${inquiry.id}/issues`, body)} />
                </>
              )}
            </SupplierQuotes>
          </div>
        )
      }}
    </RecordView>
  )
}
