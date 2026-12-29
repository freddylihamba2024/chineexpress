import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { Notice } from '@/components/shared/Notice'
import { PageState } from '@/components/shared/PageState'
import { ConfirmAction } from '@/components/shared/ConfirmAction'
import { Action } from '@/components/workspace/Action'
import { toRow } from '@/components/workspace/formBody'
import { ListHead } from '@/components/workspace/ListHead'
import { RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { activeStatuses, statusOptions } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get, post, postForm, put, remove } from '@/services/request'
import { matches } from '@/utils/matches'
import type { AdminCategory } from '../types'

const URL = '/admin/categories'

const fields = (categories: AdminCategory[], self?: number): Field[] => [
  { name: 'name', label: 'Nom', required: true },
  { name: 'parent_id', label: 'Dans la catégorie', type: 'select', options: categories.filter(({ id }) => id !== self).map(({ id, name }) => [String(id), name]) },
  { name: 'sort_order', label: 'Ordre d’affichage', type: 'integer' },
  { name: 'status', label: 'Statut', type: 'select', required: true, options: statusOptions(activeStatuses, ['active', 'inactive']) },
  { name: 'description', label: 'Description', type: 'textarea' },
]

export function CategoriesPage() {
  usePageMeta({ title: 'Catégories', noindex: true })
  const can = useCan()
  const [text, setText] = useState('')
  const [status, setStatus] = useState('')
  const { data, error, refetch } = useQuery({ queryKey: [URL], queryFn: () => get<AdminCategory[]>(URL) })

  if (!data) return <PageState error={error} onRetry={refetch} back={{ to: '/admin', label: 'Tableau de bord' }} />

  const shown = data.filter((category) => matches(text, category.name) && (!status || category.status === status))
  const nameOf = (id: number | null) => data.find((category) => category.id === id)?.name

  return (
    <>
      <ListHead title="Catégories" actions={can('products.create') && <Action open="Nouvelle catégorie" openVariant="primary" label="Créer" fields={fields(data)} initial={{ status: 'active' }} submit={(body) => post(URL, body)} />}>
        <div className="sm:min-w-64 sm:flex-1"><TextField label="Recherche" type="search" placeholder="Nom de la catégorie" value={text} onChange={({ target }) => setText(target.value)} /></div>
        <SelectField label="Statut" className="sm:w-52" value={status} onChange={({ target }) => setStatus(target.value)}>
          <option value="">Tout afficher</option>
          {statusOptions(activeStatuses, ['active', 'inactive']).map(([value, name]) => <option key={value} value={value}>{name}</option>)}
        </SelectField>
      </ListHead>
      {shown.length === 0 && <Notice title={data.length > 0 ? 'Aucune catégorie ne correspond' : 'Aucune catégorie'} />}
      {shown.length > 0 && (
        <RowList>
          {shown.map((category) => (
            <RowCard
              key={category.id}
              title={category.name}
              image={category.image_url}
              lines={[category.parent_id !== null && `Dans ${nameOf(category.parent_id)}`, `${category.product_count} produit${category.product_count > 1 ? 's' : ''}`]}
              badges={<StatusBadge of={activeStatuses} value={category.status} />}
            >
              {can('products.update') && (
                <>
                  <Action open="Modifier" label="Enregistrer" fields={fields(data, category.id)} initial={toRow(category, ['name', 'parent_id', 'sort_order', 'status', 'description'])} submit={(body) => put(`${URL}/${category.id}`, body)} />
                  <Action open="Changer l’image" label="Envoyer" fields={[{ name: 'file', label: 'Choisir une image', type: 'file', required: true }]} submit={(_, file) => postForm(`${URL}/${category.id}/image`, {}, file)} />
                </>
              )}
              {can('products.validate') && category.product_count === 0 && <ConfirmAction label="Supprimer" question={`Supprimer « ${category.name} » ?`} confirm="Oui, supprimer" action={() => remove(`${URL}/${category.id}`)} />}
            </RowCard>
          ))}
        </RowList>
      )}
    </>
  )
}
