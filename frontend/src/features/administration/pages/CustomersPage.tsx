import { Action } from '@/components/workspace/Action'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { accountStatuses, statusOptions } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post } from '@/services/request'
import { messageFields } from '../notification'
import type { CustomerRow } from '../types'

export function CustomersPage() {
  const can = useCan()

  return (
    <ListPage<CustomerRow>
      title="Clients"
      url="/admin/customers"
      search="Nom, téléphone ou e-mail"
      filters={[
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(accountStatuses) },
        { param: 'type', api: 'account_type', label: 'Compte', options: [['individual', 'Particulier'], ['business', 'Entreprise']] },
      ]}
      actions={can('customers.update') && <Action open="Écrire à tous les clients" question="Tous les clients actifs recevront cette annonce." label="Envoyer à tous" fields={messageFields} submit={(body) => post('/admin/notifications', body)} />}
      empty="Aucun client"
      row={(customer) => (
        <RowCard
          key={customer.id}
          to={`/admin/clients/${customer.id}`}
          title={customer.company_name ?? customer.name}
          lines={[customer.company_name && customer.name, customer.phone, customer.city, `${customer.order_count} commande${customer.order_count > 1 ? 's' : ''}`]}
          badges={<StatusBadge of={accountStatuses} value={customer.status} />}
        />
      )}
    />
  )
}
