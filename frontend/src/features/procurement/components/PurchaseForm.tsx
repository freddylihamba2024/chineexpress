import { useQuery } from '@tanstack/react-query'
import type { Row } from '@/components/workspace/formBody'
import { RecordForm } from '@/components/workspace/RecordForm'
import type { Option } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { searchSuppliers, staffQuery, type OrderSummary } from '@/services/staff'
import { formatMoney, toCents } from '@/utils/money'
import type { Purchase } from '../types'

interface PurchaseFormProps {
  /** Formulaire en cartes, sur sa propre page. */
  title?: string
  order: OrderSummary
  /** Brouillon à modifier. */
  purchase?: Purchase
  label: string
  submit: (body: Record<string, unknown>) => Promise<Purchase>
  onDone?: (purchase: Purchase) => unknown
}

const cents = (value = '') => {
  const text = value.replace(/\s/g, '').replace(',', '.')
  return /^\d+(\.\d{1,2})?$/.test(text) ? toCents(text) : 0
}

export function PurchaseForm({ title, order, purchase, label, submit, onDone }: PurchaseFormProps) {
  const can = useCan()
  const { data: partners = [] } = useQuery({ ...staffQuery('purchases.update_assigned'), enabled: can('purchases.update') })
  const current: Option | undefined = purchase && [String(purchase.supplier_id), purchase.supplier_name]
  // Le fournisseur déjà choisi reste proposé même s'il n'est pas dans les premiers résultats.
  const search = async (text: string) => {
    const found = await searchSuppliers(text)
    return current && !found.some(([id]) => id === current[0]) ? [current, ...found] : found
  }
  const items = order.items.map((item): Row => {
    const line = purchase?.items.find(({ order_item_id }) => order_item_id === item.id)
    return { order_item_id: String(item.id), description: line?.description ?? item.product_name, quantity: String(line?.quantity ?? item.quantity), unit_cost: line?.unit_cost ?? '' }
  })

  return (
    <RecordForm
      {...(title && { title })}
      label={label}
      variant="primary"
      fields={[
        { name: 'supplier_id', label: 'Fournisseur', type: 'lookup', required: true, search },
        { name: 'currency_code', label: 'Devise', type: 'select', required: true, options: [['CNY', 'Yuan (CNY)'], ['USD', 'Dollar (USD)']] },
        { name: 'supplier_shipping_cost', label: 'Transport en Chine', type: 'amount' },
        { name: 'supplier_order_reference', label: 'Référence chez le fournisseur' },
        { name: 'expected_ready_at', label: 'Marchandise prête le', type: 'date' },
        ...(partners.length > 0 || purchase?.partner_id ? [{ name: 'partner_id', label: 'Partenaire en Chine', type: 'select' as const, options: partners }] : []),
      ]}
      lists={[
        {
          name: 'items',
          title: 'Articles',
          help: 'Videz le coût d’un article acheté ailleurs.',
          skipWithout: 'unit_cost',
          inline: true,
          heading: (row) => {
            const item = order.items.find(({ id }) => String(id) === row.order_item_id)
            return item && <><span className="font-title text-title-md text-primary-navy">{item.product_name}</span><span className="block text-body-sm font-normal text-light-on-surface-variant">Quantité commandée : {item.quantity}</span></>
          },
          fields: [
            { name: 'quantity', label: 'Quantité achetée', type: 'integer', required: true },
            { name: 'unit_cost', label: 'Coût par pièce', type: 'amount', required: true },
            { name: 'description', label: 'Description pour le fournisseur', wide: true },
          ],
        },
      ]}
      initial={{
        supplier_id: current?.[0] ?? '',
        currency_code: purchase?.currency_code ?? 'CNY',
        supplier_shipping_cost: purchase?.supplier_shipping_cost ?? '',
        supplier_order_reference: purchase?.supplier_order_reference ?? '',
        expected_ready_at: purchase?.expected_ready_at?.slice(0, 10) ?? '',
        partner_id: String(purchase?.partner_id ?? ''),
      }}
      rows={{ items }}
      summary={(values, rows) => {
        const total = (rows.items ?? []).reduce((sum, row) => sum + cents(row.unit_cost) * (Number(row.quantity) || 0), cents(values.supplier_shipping_cost))
        return <p className="flex flex-wrap items-baseline gap-gutter-sm">Total de l’achat <strong className="font-headline text-headline-sm text-primary-navy tabular-nums">{formatMoney((total / 100).toFixed(2), values.currency_code ?? 'CNY')}</strong></p>
      }}
      submit={submit}
      {...(onDone && { onDone })}
    />
  )
}
