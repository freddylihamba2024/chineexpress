import { useQuery } from '@tanstack/react-query'
import { useDeferredValue } from 'react'
import { useNavigate } from 'react-router'
import { Facts, PageHead, Panel } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { RecordForm } from '@/components/workspace/RecordForm'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { post, put } from '@/services/request'
import { searchSuppliers } from '@/services/staff'
import { formatDate } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { listCategories, suggestPrices } from '../api/products'
import { cleanNumber } from '../review'
import type { AdminProduct } from '../types'

const tier = (price: string, minimum: string) => [{ min_quantity: Number(minimum) || 1, price, currency: 'CNY' }]

/** Prix proposé d'après la marge, avant l'enregistrement. */
function SellingPrice({ price, category }: { price: string; category: string }) {
  const cost = useDeferredValue(cleanNumber(price))
  const { data } = useQuery({
    queryKey: ['admin', 'selling-price', cost, category],
    queryFn: () => suggestPrices(tier(cost, '1'), undefined, category),
    enabled: /^(?=.*[1-9])\d{1,8}(\.\d{1,4})?$/.test(cost),
  })
  const result = data?.tiers[0]
  if (!data || !result) return null

  return (
    <div className="rounded bg-soft-gray p-gutter-lg">
      {result.unit_price === null ? (
        <p>Enregistrez le taux du yuan dans « Marge et taux » pour obtenir un prix de vente.</p>
      ) : (
        <Facts rows={[['Taux du yuan', data.cny_rate && `1 $ = ${Number(data.cny_rate).toLocaleString('fr-FR', { maximumFractionDigits: 4 })} ¥${data.cny_rate_at ? ` (${formatDate(data.cny_rate_at)})` : ''}`], ['Coût en dollars', result.cost_usd && formatMoney(result.cost_usd, 'USD')], ['Marge', `${data.margin_percent.replace('.', ',')} %`], ['Prix de vente proposé, hors transport', formatMoney(result.unit_price, 'USD'), 'total']]} />
      )}
    </div>
  )
}

/** Le produit d'abord, puis sa variante et son fournisseur : renvoie ce qui n'a pas pu être enregistré. */
async function create({ supplier_id, cost, minimum_order_quantity, weight_kg, ...identity }: Record<string, unknown>, complete: boolean) {
  const price = cost ? String(cost) : ''
  const minimum = String(minimum_order_quantity ?? '1')
  const suggested = price && complete ? (await suggestPrices(tier(price, minimum), undefined, identity.category_id ? String(identity.category_id) : undefined)).tiers[0] : undefined
  const product = await post<AdminProduct>('/admin/products', identity)
  if (!complete) return { product, problems: [] }

  const problems: string[] = []
  const attempt = async (label: string, action: () => Promise<unknown>) => {
    try {
      await action()
    } catch (error) {
      const { message, fields } = toApiError(error)
      problems.push(`${label} : ${Object.values(fields)[0] ?? message}`)
    }
  }

  await attempt('Prix, quantité et poids', () =>
    post(`/admin/products/${product.id}/variants`, { name: 'Standard', indicative_price: suggested?.unit_price, minimum_order_quantity: minimum, weight_kg, is_active: 1 }),
  )
  if (supplier_id) await attempt('Fournisseur', () => put(`/admin/suppliers/${String(supplier_id)}/products/${product.id}`, { current_unit_price: price || null, currency_code: 'CNY', moq: minimum, is_preferred: 1 }))
  return { product, problems }
}

export function NewProductPage() {
  usePageMeta({ title: 'Ajouter un produit', noindex: true })
  const navigate = useNavigate()
  const can = useCan()
  const { data: categories = [] } = useQuery({ queryKey: ['catalog', 'categories'], queryFn: listCategories })
  const complete = can('products.update')
  const withSupplier = complete && can('suppliers.view') && can('suppliers.update')

  const fields: Field[] = [
    { name: 'name', label: 'Nom du produit', required: true, wide: true, placeholder: 'Ex. : Kit solaire portable 300 W' },
    { name: 'category_id', label: 'Catégorie', type: 'select', options: categories.map(({ id, name }) => [String(id), name]) },
    ...(withSupplier ? [{ name: 'supplier_id', label: 'Fournisseur', type: 'lookup' as const, search: searchSuppliers }] : []),
    ...(complete
      ? [
          { name: 'cost', label: 'Prix fournisseur indicatif (CNY)', type: 'amount' as const, placeholder: '0,00' },
          { name: 'minimum_order_quantity', label: 'Quantité minimale', type: 'integer' as const, required: true },
          { name: 'weight_kg', label: 'Poids unitaire estimé (kg)', type: 'amount' as const, placeholder: '0,00' },
        ]
      : []),
    { name: 'description', label: 'Description', type: 'textarea', placeholder: 'Caractéristiques principales, variantes disponibles…' },
  ]

  return (
    <>
      <PageHead title="Ajouter un produit" back={{ to: '/admin/produits', label: 'Produits' }} />
      <Panel title="Identité et tarification" className="max-w-4xl" help="Le produit reste en brouillon. Vous ajoutez les photos à l’étape suivante.">
        <RecordForm
          label="Enregistrer le produit"
          variant="primary"
          fields={fields}
          initial={{ minimum_order_quantity: '1' }}
          summary={(values) => complete && <SellingPrice price={values.cost ?? ''} category={values.category_id ?? ''} />}
          submit={(body) => create(body, complete)}
          onDone={({ product, problems }) => navigate(`/admin/produits/${product.id}`, { state: { problems } })}
        />
      </Panel>
    </>
  )
}
