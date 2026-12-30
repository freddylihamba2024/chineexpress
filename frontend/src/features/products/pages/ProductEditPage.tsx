import { useQuery } from '@tanstack/react-query'
import { Link, useLocation, useParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { Action } from '@/components/workspace/Action'
import { toRow } from '@/components/workspace/formBody'
import { Columns, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, put, remove } from '@/services/request'
import { formatMoney } from '@/utils/money'
import { listCategories } from '../api/products'
import { PhotosPanel } from '../components/PhotosPanel'
import { StatusActions } from '../components/StatusActions'
import { VariantPhotos } from '../components/VariantPhotos'
import { identityFields, variantFields } from '../productFields'
import { productStatus } from '../status'
import type { AdminProduct, Variant } from '../types'

const back = { to: '/admin/produits', label: 'Produits' }

function VariantEditor({ variant }: { variant: Variant }) {
  return (
    <details className="rounded-md border border-border-subtle px-gutter-lg open:border-primary-navy">
      <summary className="flex min-h-11 cursor-pointer flex-wrap items-center justify-between gap-gutter-sm py-gutter-sm">
        <span className="font-title text-title-md text-primary-navy">{variant.name}{!variant.is_active && ' (indisponible)'}</span>
        <span className="tabular-nums">{variant.indicative_price === null ? 'Sur devis' : formatMoney(variant.indicative_price, 'USD')} (min. {variant.minimum_order_quantity} pièce{variant.minimum_order_quantity > 1 && 's'})</span>
      </summary>
      <div className="flex flex-col gap-gutter-xl py-gutter-md">
        <RecordForm
          label="Enregistrer la variante"
          fields={variantFields}
          initial={{ ...toRow(variant, ['name', 'sku', 'indicative_price', 'minimum_order_quantity', 'weight_kg']), is_active: variant.is_active ? '1' : '0' }}
          // Les options de la variante ne sont pas modifiées ici, mais l'API les effacerait si elles manquaient.
          submit={(body) => put(`/admin/variants/${variant.id}`, { ...body, ...(variant.attributes && { attributes: variant.attributes }) })}
        />
        <div className="rounded-md bg-soft-gray p-gutter-lg">
          <RecordForm
            label="Enregistrer les prix par quantité"
            lists={[
              {
                name: 'tiers',
                title: 'Prix par quantité',
                blank: { min_quantity: '', unit_price: '' },
                add: 'Ajouter un palier',
                fields: [
                  { name: 'min_quantity', label: 'À partir de', type: 'integer', required: true },
                  { name: 'unit_price', label: 'Prix par pièce (USD)', type: 'amount', required: true },
                ],
              },
            ]}
            rows={{ tiers: variant.price_tiers.map((tier) => toRow(tier, ['min_quantity', 'unit_price'])) }}
            submit={(body) => put(`/admin/variants/${variant.id}/price-tiers`, body)}
          />
        </div>
      </div>
    </details>
  )
}

function Sources({ product, canEdit }: { product: AdminProduct; canEdit: boolean }) {
  return (
    <Panel title="Liens d’origine" help="Jamais visibles par le client." confidential>
      <ul className="mb-gutter-md divide-y divide-border-subtle">
        {product.sources.map((source) => (
          <li key={source.id} className="flex flex-col gap-gutter-xs py-gutter-sm">
            <a href={source.source_url} target="_blank" rel="noreferrer" className="line-clamp-2 break-all text-express-orange-text underline">{source.source_title ?? source.source_url}</a>
            <span className="text-light-on-surface-variant">{[source.platform, source.source_price && formatMoney(source.source_price, source.source_currency)].filter(Boolean).join(' · ')}</span>
            {canEdit && <ConfirmAction label="Retirer ce lien" question="Retirer ce lien du produit ?" confirm="Oui, retirer" action={() => remove(`/admin/products/${product.id}/sources/${source.id}`)} />}
          </li>
        ))}
      </ul>
      {canEdit && (
        <Action
          open="Ajouter un lien"
          label="Ajouter"
          fields={[
            { name: 'source_url', label: 'Lien', type: 'url', required: true, wide: true },
            { name: 'source_price', label: 'Prix', type: 'amount' },
            { name: 'source_currency', label: 'Devise', type: 'select', options: [['CNY', 'Yuan (CNY)'], ['USD', 'Dollar (USD)']] },
          ]}
          submit={(body) => post(`/admin/products/${product.id}/sources`, body)}
        />
      )}
    </Panel>
  )
}

export function ProductEditPage() {
  const { id } = useParams()
  const can = useCan()
  /** Champs refusés juste après la création. */
  const { state } = useLocation() as { state: { problems?: string[] } | null }
  const { data: categories = [] } = useQuery({ queryKey: ['catalog', 'categories'], queryFn: listCategories })
  const canEdit = can('products.update')

  return (
    <RecordView<AdminProduct> url={`/admin/products/${id}`} title={({ name }) => name} back={back}>
      {(product) => {
        const { category } = product
        // Une catégorie désactivée n'est plus dans la liste publique.
        const choices = category && !categories.some((item) => item.id === category.id) ? [...categories, category] : categories
        return (
          <>
            <PageHead title={product.name} back={back} badge={<StatusBadge of={productStatus} value={product.status} />} meta={product.status === 'published' && <Link to={`/produits/${product.slug}`} className="underline">Voir dans la boutique</Link>}>
              {can('products.validate') && <StatusActions product={product} full />}
            </PageHead>
            {state?.problems && state.problems.length > 0 && (
              <div className="mb-gutter-lg"><FormAlert>Le produit est créé, mais ceci n’a pas été enregistré. {state.problems.join(' ')} Complétez la fiche ci-dessous.</FormAlert></div>
            )}
            <Columns
              aside={
                <>
                  <Sources product={product} canEdit={canEdit} />
                  {product.suppliers && product.suppliers.length > 0 && (
                    <Panel title="Fournisseurs">
                      <ul className="flex flex-col gap-gutter-sm">
                        {product.suppliers.map((supplier) => (
                          <li key={supplier.id} className="rounded-md border border-border-subtle p-gutter-md break-words">
                            {can('suppliers.view') ? <Link to={`/admin/fournisseurs/${supplier.supplier_id}`} className="underline">{supplier.supplier_name}</Link> : supplier.supplier_name}
                            {supplier.current_unit_price && ` : ${formatMoney(supplier.current_unit_price, supplier.currency_code)}`}
                          </li>
                        ))}
                      </ul>
                    </Panel>
                  )}
                </>
              }
            >
              <fieldset disabled={!canEdit} className="contents">
                <Panel title="Identité">
                  <RecordForm
                    label="Enregistrer"
                    variant="primary"
                    fields={identityFields(choices)}
                    initial={{ ...toRow(product, ['name', 'brand', 'sku', 'short_description', 'description']), category_id: String(category?.id ?? '') }}
                    submit={(body) => put(`/admin/products/${product.id}`, body)}
                  />
                </Panel>
                <PhotosPanel product={product} canEdit={canEdit} />
                <VariantPhotos product={product} />
                <Panel
                  title="Variantes et prix"
                  action={canEdit && <Action open="Ajouter une variante" label="Ajouter" fields={variantFields} initial={{ is_active: '1', minimum_order_quantity: '1' }} submit={(body) => post(`/admin/products/${product.id}/variants`, body)} />}
                >
                  <div className="flex flex-col gap-gutter-md">{product.variants.map((variant) => <VariantEditor key={variant.id} variant={variant} />)}</div>
                </Panel>
                <Panel title="Caractéristiques">
                  <RecordForm
                    label="Enregistrer"
                    lists={[{ name: 'attributes', title: 'Affichées sur la fiche du produit', blank: { name: '', value: '' }, fields: [{ name: 'name', label: 'Nom', required: true }, { name: 'value', label: 'Valeur', required: true }] }]}
                    rows={{ attributes: product.attributes.map((attribute) => toRow(attribute, ['name', 'value'])) }}
                    submit={(body) => put(`/admin/products/${product.id}/attributes`, body)}
                  />
                </Panel>
              </fieldset>
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
