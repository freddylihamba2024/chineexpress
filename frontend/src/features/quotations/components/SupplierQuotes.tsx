import type { ReactNode } from 'react'
import { FileLinks } from '@/components/shared/FileLinks'
import { Action } from '@/components/workspace/Action'
import { Panel, StatusBadge } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { supplierQuoteStatuses, verificationStatuses, type Option } from '@/constants/statuses'
import { post, postForm } from '@/services/request'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import type { InquiryItem, SupplierQuote } from '../types/staff'

interface SupplierQuotesProps {
  /** « /admin » ou « /partner » : mêmes propositions, droits différents. */
  api: '/admin' | '/partner'
  inquiryId: number
  items: InquiryItem[]
  quotes: SupplierQuote[]
  searchSuppliers: (text: string) => Promise<Option[]>
  canPropose: boolean
  /** Boutons propres à l'équipe. */
  decide?: (quote: SupplierQuote) => ReactNode
  children?: ReactNode
}

export function SupplierQuotes({ api, inquiryId, items, quotes, searchSuppliers, canPropose, decide, children }: SupplierQuotesProps) {
  const fields: Field[] = [
    { name: 'inquiry_item_id', label: 'Article', type: 'select', required: true, wide: true, options: items.map(({ id, product_name, quantity }) => [String(id), `${product_name} (${quantity})`]) },
    { name: 'supplier_id', label: 'Fournisseur', type: 'lookup', required: true, wide: true, search: searchSuppliers },
    { name: 'quantity', label: 'Quantité chiffrée', type: 'integer', required: true },
    { name: 'unit_price', label: 'Prix par pièce', type: 'amount', required: true },
    { name: 'currency_code', label: 'Devise', type: 'select', required: true, options: [['CNY', 'Yuan (CNY)'], ['USD', 'Dollar (USD)']] },
    { name: 'moq', label: 'Minimum de commande', type: 'integer' },
    { name: 'production_days', label: 'Fabrication (jours)', type: 'integer' },
    { name: 'valid_until', label: 'Valable jusqu’au', type: 'date' },
    { name: 'supplier_reference', label: 'Référence du fournisseur' },
    { name: 'notes', label: 'Remarques', type: 'textarea' },
  ]

  const add = (
    <Action
      open="Ajouter une proposition"
      openVariant="outline"
      label="Enregistrer la proposition"
      fields={fields}
      initial={{ currency_code: 'CNY', ...(items.length === 1 && { inquiry_item_id: String(items[0]!.id), quantity: String(items[0]!.quantity) }) }}
      submit={(body) => post(`${api}/inquiries/${inquiryId}/supplier-quotes`, body)}
    />
  )

  return (
    <Panel title="Propositions des fournisseurs" help="Jamais visibles par le client." confidential action={canPropose && add}>
      {quotes.length === 0 ? (
        <p>Aucune proposition pour le moment.</p>
      ) : (
        <ul className="divide-y divide-border-subtle">
          {quotes.map((quote) => (
            <li key={quote.id} className="flex flex-col gap-gutter-sm py-gutter-md">
              <div className="flex flex-wrap items-start justify-between gap-gutter-sm">
                <div className="min-w-0 break-words">
                  <p className="font-title text-title-md text-primary-navy">{quote.supplier_name}</p>
                  <p className="text-light-on-surface-variant">{[quote.product_name, quote.supplier_reference].filter(Boolean).join(' · ')}</p>
                </div>
                <div className="flex flex-wrap gap-gutter-xs">
                  {quote.supplier_verification !== 'verified' && <StatusBadge of={verificationStatuses} value={quote.supplier_verification} />}
                  <StatusBadge of={supplierQuoteStatuses} value={quote.status} />
                </div>
              </div>
              {/* Mêmes colonnes pour chaque proposition, pour comparer d'une ligne à l'autre. */}
              <dl className="grid grid-cols-2 gap-gutter-md rounded-md bg-soft-gray p-gutter-md sm:grid-cols-4">
                {[
                  ['Prix par pièce', formatMoney(quote.unit_price, quote.currency_code)],
                  ['Quantité', quote.moq ? `${quote.quantity} (min. ${quote.moq})` : quote.quantity],
                  ['Fabrication', quote.production_days ? `${quote.production_days} jours` : '—'],
                  ['Valable jusqu’au', quote.valid_until ? formatDate(quote.valid_until) : '—'],
                ].map(([label, value]) => (
                  <div key={label} className="min-w-0">
                    <dt className="text-body-sm text-light-on-surface-variant">{label}</dt>
                    <dd className="font-semibold break-words tabular-nums">{value}</dd>
                  </div>
                ))}
              </dl>
              {quote.notes && <p className="break-words whitespace-pre-line">{quote.notes}</p>}
              <FileLinks files={quote.files} />
              <div className="flex flex-wrap gap-gutter-sm">
                {decide?.(quote)}
                {canPropose && <Action open="Joindre un fichier" label="Envoyer" fields={[{ name: 'file', label: 'Choisir un fichier', type: 'file', required: true }]} submit={(_, file) => postForm(`${api}/supplier-quotes/${quote.id}/files`, {}, file)} />}
              </div>
            </li>
          ))}
        </ul>
      )}
      {children}
    </Panel>
  )
}
