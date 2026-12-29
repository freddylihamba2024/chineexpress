import { Link, useParams } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { buttonClass } from '@/components/ui/buttonClass'
import { Action } from '@/components/workspace/Action'
import { toRow } from '@/components/workspace/formBody'
import { Columns, FactGrid, Facts, PageHead, Panel, RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { RecordView } from '@/components/workspace/RecordView'
import { contactColumns, contactList, supplierFields } from '@/components/workspace/supplierFields'
import { activeStatuses, labelOf, statusOptions, supplierTypes, verificationStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { getPage, put } from '@/services/request'
import { formatMoney } from '@/utils/money'
import type { Supplier, SupplierProduct } from '../types'

const back = { to: '/admin/fournisseurs', label: 'Fournisseurs' }

const termFields: Field[] = [
  { name: 'supplier_product_url', label: 'Lien du produit chez ce fournisseur', type: 'url', wide: true },
  { name: 'supplier_sku', label: 'Référence' },
  { name: 'current_unit_price', label: 'Prix par pièce', type: 'amount' },
  { name: 'currency_code', label: 'Devise', type: 'select', options: [['CNY', 'Yuan (CNY)'], ['USD', 'Dollar (USD)']] },
  { name: 'moq', label: 'Minimum de commande', type: 'integer' },
  { name: 'lead_time_days', label: 'Délai (jours)', type: 'integer' },
  { name: 'status', label: 'Statut', type: 'select', options: [['active', 'Actif'], ['inactive', 'Inactif'], ['unverified', 'Non vérifié']] },
  { name: 'is_preferred', label: 'Fournisseur préféré pour ce produit', type: 'checkbox' },
]

const searchProducts = async (search: string) => (await getPage<{ id: number; name: string }>('/admin/products', { search, per_page: 50 })).rows.map(({ id, name }): [string, string] => [String(id), name])

function Products({ supplier, canEdit }: { supplier: Supplier; canEdit: boolean }) {
  const save = (body: Record<string, unknown>, productId: unknown) => put(`/admin/suppliers/${supplier.id}/products/${String(productId)}`, body)
  const initial = (item: SupplierProduct) => ({ ...toRow(item, termFields.map(({ name }) => name)), is_preferred: item.is_preferred ? '1' : '0' })

  return (
    <Panel
      title="Produits liés"
      action={
        canEdit && (
          <Action
            open="Lier un produit"
            label="Lier"
            fields={[{ name: 'product_id', label: 'Produit', type: 'lookup', required: true, wide: true, search: searchProducts }, ...termFields]}
            initial={{ currency_code: 'CNY' }}
            submit={({ product_id, ...body }) => save(body, product_id)}
          />
        )
      }
    >
      {supplier.products.length === 0 && <p className="text-light-on-surface-variant">Aucun produit lié pour le moment.</p>}
      <RowList flush>
        {supplier.products.map((item) => (
          <RowCard
            key={item.id}
            to={`/admin/produits/${item.product_id}`}
            title={item.product_name}
            lines={[`Minimum : ${item.moq} pièce${item.moq > 1 ? 's' : ''}`, item.lead_time_days !== null && `Délai : ${item.lead_time_days} jour${item.lead_time_days > 1 ? 's' : ''}`, item.supplier_sku && `Réf. ${item.supplier_sku}`]}
            badges={item.is_preferred && <Badge>Préféré</Badge>}
            end={item.current_unit_price && formatMoney(item.current_unit_price, item.currency_code)}
          >
            {canEdit && <Action open="Modifier" label="Enregistrer" fields={termFields} initial={initial(item)} submit={(body) => save(body, item.product_id)} />}
          </RowCard>
        ))}
      </RowList>
    </Panel>
  )
}

export function SupplierPage() {
  const { id } = useParams()
  const can = useCan()
  const canEdit = can('suppliers.update')

  return (
    <RecordView<Supplier> url={`/admin/suppliers/${id}`} title={({ name }) => name} back={back}>
      {(supplier) => {
        const contacts = supplier.contacts.map((contact) => toRow(contact, contactColumns))
        return (
          <>
            <PageHead
              title={supplier.name}
              back={back}
              badge={<><StatusBadge of={verificationStatuses} value={supplier.verification_status} /><StatusBadge of={activeStatuses} value={supplier.status} /></>}
              meta={<>{[supplier.city, supplier.country, supplier.platform].filter(Boolean).join(' · ')}{supplier.profile_url && <> · <a href={supplier.profile_url} target="_blank" rel="noreferrer" className="underline">Voir son profil</a></>}</>}
            >
              {can('purchases.view') && <Link to={`/admin/achats?fournisseur=${supplier.id}`} className={buttonClass('outline', 'min-h-11')}>Ses achats</Link>}
            </PageHead>
            <Columns
              aside={
                <Panel title="Contrôle" help="Un fournisseur bloqué ne peut plus recevoir d’achat.">
                  <Facts rows={[['Vérification', <StatusBadge key="verification" of={verificationStatuses} value={supplier.verification_status} />], ['Statut', <StatusBadge key="statut" of={activeStatuses} value={supplier.status} />]]} />
                  {can('suppliers.validate') && (
                    <div className="mt-gutter-lg flex flex-wrap gap-gutter-sm">
                      <Action open="Changer la vérification" label="Enregistrer" fields={[{ name: 'verification_status', label: 'Vérification', type: 'select', required: true, wide: true, options: statusOptions(verificationStatuses) }]} initial={toRow(supplier, ['verification_status'])} submit={(body) => put(`/admin/suppliers/${supplier.id}/verification`, body)} />
                      <Action open="Changer le statut" label="Enregistrer" fields={[{ name: 'status', label: 'Statut', type: 'select', required: true, wide: true, options: statusOptions(activeStatuses) }]} initial={toRow(supplier, ['status'])} submit={(body) => put(`/admin/suppliers/${supplier.id}/status`, body)} />
                    </div>
                  )}
                </Panel>
              }
            >
              <Panel
                title="Fiche"
                action={
                  canEdit && (
                    <Action
                      open="Modifier la fiche et les contacts"
                      label="Enregistrer"
                      fields={[...supplierFields, { name: 'website_url', label: 'Site', type: 'url' }, { name: 'external_supplier_id', label: 'Identifiant sur la plateforme' }]}
                      lists={[contactList]}
                      // country_id n'a pas de champ : il est renvoyé tel quel.
                      initial={toRow(supplier, ['name', 'supplier_type', 'city', 'profile_url', 'notes', 'website_url', 'external_supplier_id', 'country_id'])}
                      rows={{ contacts }}
                      submit={(body) => put(`/admin/suppliers/${supplier.id}`, body)}
                    />
                  )
                }
              >
                <FactGrid
                  rows={[
                    ['Nom', <strong key="nom">{supplier.name}</strong>],
                    ['Ville', [supplier.city, supplier.country].filter(Boolean).join(', ')],
                    ['Source', supplier.platform],
                    ['Type', labelOf(supplierTypes, supplier.supplier_type)],
                    ['Site', supplier.website_url && <a href={supplier.website_url} target="_blank" rel="noreferrer" className="break-all underline">{supplier.website_url}</a>],
                    ['Identifiant sur la plateforme', supplier.external_supplier_id],
                    ['Notes', supplier.notes && <span className="whitespace-pre-line">{supplier.notes}</span>],
                  ]}
                />
              </Panel>
              <Panel title="Contacts">
                {contacts.length === 0 && <p className="text-light-on-surface-variant">Aucun contact enregistré.</p>}
                <ul className="divide-y divide-border-subtle">
                  {contacts.map((contact, index) => (
                    <li key={index} className="py-gutter-md first:pt-0 last:pb-0">
                      <FactGrid rows={[['Interlocuteur', contact.contact_name && <strong>{contact.contact_name}</strong>], [contact.messaging_app || 'Messagerie', contact.messaging_handle], ['Téléphone', contact.phone], ['E-mail', contact.email]]} />
                    </li>
                  ))}
                </ul>
              </Panel>
              <Products supplier={supplier} canEdit={canEdit && can('products.view')} />
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
