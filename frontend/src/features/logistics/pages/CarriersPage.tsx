import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Action } from '@/components/workspace/Action'
import { toRow } from '@/components/workspace/formBody'
import { ListHead } from '@/components/workspace/ListHead'
import { RowCard, RowList, StatusBadge } from '@/components/workspace/parts'
import type { Field } from '@/components/workspace/RecordForm'
import { activeStatuses, labelOf, labelOptions, statusOptions, transportModes } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { get, post, put } from '@/services/request'
import { matches } from '@/utils/matches'
import type { Carrier } from '../types'

const URL = '/admin/shipping-partners'
const fields: Field[] = [
  { name: 'name', label: 'Nom', required: true },
  { name: 'service_type', label: 'Transport', type: 'select', required: true, options: labelOptions(transportModes) },
  { name: 'contact_name', label: 'Contact' },
  { name: 'phone', label: 'Téléphone', type: 'tel' },
  { name: 'email', label: 'E-mail', type: 'email' },
  { name: 'website_url', label: 'Site', type: 'url' },
  { name: 'status', label: 'Statut', type: 'select', required: true, options: statusOptions(activeStatuses, ['active', 'inactive']) },
  { name: 'notes', label: 'Notes', type: 'textarea' },
]

export function CarriersPage() {
  usePageMeta({ title: 'Transporteurs', noindex: true })
  const can = useCan()
  const { data, error, refetch } = useQuery({ queryKey: [URL], queryFn: () => get<Carrier[]>(URL) })

  const [text, setText] = useState('')
  const [mode, setMode] = useState('')
  const shown = data?.filter((carrier) => matches(text, carrier.name, carrier.contact_name) && (!mode || carrier.service_type === mode))

  return (
    <>
      <ListHead
        title="Transporteurs"
        actions={can('shipments.create') && <Action open="Nouveau transporteur" openVariant="primary" label="Créer" fields={fields} initial={{ service_type: 'air', status: 'active' }} submit={(body) => post(URL, body)} />}
      >
        <div className="sm:min-w-64 sm:flex-1"><TextField label="Recherche" type="search" placeholder="Nom ou contact" value={text} onChange={({ target }) => setText(target.value)} /></div>
        <SelectField label="Mode" className="sm:w-52" value={mode} onChange={({ target }) => setMode(target.value)}>
          <option value="">Tout afficher</option>
          {labelOptions(transportModes).map(([value, name]) => <option key={value} value={value}>{name}</option>)}
        </SelectField>
      </ListHead>
      {!shown ? (
        error ? <LoadError error={error} onRetry={refetch} /> : <p role="status">Chargement…</p>
      ) : shown.length === 0 ? (
        <Notice title={data?.length ? 'Aucun transporteur ne correspond' : 'Aucun transporteur'} />
      ) : (
        <RowList>
          {shown.map((carrier) => (
            <RowCard key={carrier.id} title={carrier.name} lines={[labelOf(transportModes, carrier.service_type), carrier.contact_name && `Contact : ${carrier.contact_name}`, carrier.phone, carrier.email]} badges={<StatusBadge of={activeStatuses} value={carrier.status} />}>
              {can('shipments.update') && <Action open="Modifier" label="Enregistrer" fields={fields} initial={toRow(carrier, fields.map(({ name }) => name))} submit={(body) => put(`${URL}/${carrier.id}`, body)} />}
            </RowCard>
          ))}
        </RowList>
      )}
    </>
  )
}
