import { toRow } from '@/components/workspace/formBody'
import { RecordForm } from '@/components/workspace/RecordForm'
import { purchaseSteps, statusOptions } from '@/constants/statuses'
import { put } from '@/services/request'
import type { PartnerPurchaseRow } from '../types'

const steps = Object.keys(purchaseSteps)

/** Avancement en Chine : jamais en arrière, sauf pour signaler ou lever une difficulté. */
export function StepForm({ purchase, api }: { purchase: PartnerPurchaseRow; api: '/admin' | '/partner' }) {
  const next = purchase.step === 'issue' ? steps.filter((step) => step !== 'issue') : steps.slice(steps.indexOf(purchase.step) + 1)

  return (
    <RecordForm
      label="Enregistrer l’avancement"
      {...(api === '/partner' && { variant: 'primary' as const })}
      fields={[
        { name: 'step', label: 'Nouvelle étape', type: 'select', required: true, wide: true, options: statusOptions(purchaseSteps, next) },
        { name: 'expected_ready_at', label: 'Marchandise prête le', type: 'date' },
        { name: 'supplier_order_reference', label: 'Référence chez le fournisseur' },
        { name: 'note', label: 'Note, à remplir en cas de difficulté', type: 'textarea' },
      ]}
      initial={{ ...toRow(purchase, ['supplier_order_reference']), expected_ready_at: purchase.expected_ready_at?.slice(0, 10) ?? '' }}
      submit={(body) => put(`${api}/purchases/${purchase.id}/step`, body)}
    />
  )
}
