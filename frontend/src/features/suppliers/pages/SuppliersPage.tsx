import { useNavigate } from 'react-router'
import { Action } from '@/components/workspace/Action'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { contactList, supplierFields } from '@/components/workspace/supplierFields'
import { activeStatuses, labelOf, labelOptions, statusOptions, supplierTypes, verificationStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post } from '@/services/request'
import type { Supplier, SupplierRow } from '../types'

export function SuppliersPage() {
  const can = useCan()
  const navigate = useNavigate()

  return (
    <ListPage<SupplierRow>
      title="Fournisseurs"
      help="Jamais visibles par le client."
      url="/admin/suppliers"
      search="Nom ou ville"
      filters={[
        { param: 'verification', api: 'verification', label: 'Vérification', options: statusOptions(verificationStatuses) },
        { param: 'type', api: 'type', label: 'Type', options: labelOptions(supplierTypes) },
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(activeStatuses) },
      ]}
      actions={
        can('suppliers.create') && (
          <Action open="Nouveau fournisseur" openVariant="primary" label="Créer" fields={supplierFields} lists={[contactList]} submit={(body) => post<Supplier>('/admin/suppliers', body)} onDone={({ id }) => navigate(`/admin/fournisseurs/${id}`)} />
        )
      }
      empty="Aucun fournisseur"
      row={(supplier) => (
        <RowCard
          key={supplier.id}
          to={`/admin/fournisseurs/${supplier.id}`}
          title={supplier.name}
          lines={[labelOf(supplierTypes, supplier.supplier_type), supplier.city, supplier.platform]}
          badges={<><StatusBadge of={verificationStatuses} value={supplier.verification_status} />{supplier.status !== 'active' && <StatusBadge of={activeStatuses} value={supplier.status} />}</>}
        />
      )}
    />
  )
}
