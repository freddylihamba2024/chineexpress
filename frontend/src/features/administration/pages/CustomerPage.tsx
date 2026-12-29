import { Link, useParams } from 'react-router'
import { buttonClass } from '@/components/ui/buttonClass'
import { Action } from '@/components/workspace/Action'
import { Badge } from '@/components/ui/Badge'
import { AddressText, Columns, FactGrid, Facts, PageHead, Panel, StatusBadge } from '@/components/workspace/parts'
import { RecordView } from '@/components/workspace/RecordView'
import { accountStatuses } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { post, put } from '@/services/request'
import { formatDate, formatDateTime } from '@/utils/date'
import { formatMoney } from '@/utils/money'
import { messageFields } from '../notification'
import type { Customer } from '../types'

const back = { to: '/admin/clients', label: 'Clients' }
const nameOf = ({ profile }: Customer) => `${profile.first_name} ${profile.last_name}`

export function CustomerPage() {
  const { id } = useParams()
  const can = useCan()

  return (
    <RecordView<Customer> url={`/admin/customers/${id}`} title={nameOf} back={back}>
      {(customer) => {
        const { profile, company, addresses, activity } = customer
        const setStatus = (status: string) => () => put(`/admin/customers/${profile.id}/status`, { status })
        return (
          <>
            <PageHead title={company?.company_name ?? nameOf(customer)} back={back} badge={<StatusBadge of={accountStatuses} value={profile.status} />} meta={[company?.company_name && nameOf(customer), `Inscrit le ${formatDate(profile.created_at)}`, (addresses.find(({ is_default }) => is_default) ?? addresses[0])?.city].filter(Boolean).join(' · ')}>
              {can('inquiries.view') && <Link to={`/admin/demandes?client=${profile.id}`} className={buttonClass('outline', 'min-h-11')}>Ses demandes</Link>}
              {can('orders.view') && <Link to={`/admin/commandes?client=${profile.id}`} className={buttonClass('outline', 'min-h-11')}>Ses commandes</Link>}
            </PageHead>
            <Columns
              aside={
                <>
                  <Panel title="Activité">
                    <Facts rows={[['Demandes', activity.inquiries], ['Commandes', activity.orders], ['Dernière commande', activity.last_order_at && formatDate(activity.last_order_at)], ['Total payé', formatMoney(activity.amount_paid, 'USD'), 'total']]} />
                  </Panel>
                  {can('customers.update') && (
                    <Panel title="Actions">
                      <div className="flex flex-col gap-gutter-sm">
                        <Action open="Envoyer une notification" openVariant="primary" label="Envoyer" fields={messageFields} submit={(body) => post('/admin/notifications', { ...body, user_id: profile.id })} />
                        {profile.status === 'active' ? (
                          <Action open="Suspendre le compte" openVariant="danger" question="Le client sera déconnecté et ne pourra plus se connecter." label="Oui, suspendre" variant="danger" submit={setStatus('suspended')} />
                        ) : (
                          <Action open="Réactiver le compte" question="Le client pourra de nouveau se connecter." label="Oui, réactiver" submit={setStatus('active')} />
                        )}
                      </div>
                    </Panel>
                  )}
                </>
              }
            >
              <Panel title="Coordonnées">
                <FactGrid
                  rows={[
                    ['Téléphone', `${profile.phone}${profile.phone_verified ? ' (vérifié)' : ''}`],
                    ['E-mail', profile.email],
                    ['RCCM', company?.rccm_number],
                    ['Numéro d’impôt', company?.tax_number],
                    ['Dernière connexion', profile.last_login_at && formatDateTime(profile.last_login_at)],
                  ]}
                />
              </Panel>
              <Panel title="Adresses">
                {addresses.length === 0 ? <p className="text-light-on-surface-variant">Aucune adresse.</p> : <ul className="flex flex-col gap-gutter-md">{addresses.map((address) => <li key={address.id} className="flex flex-wrap items-start justify-between gap-gutter-sm rounded border border-border-subtle p-gutter-md"><AddressText address={address} />{address.is_default && <Badge tone="success">Par défaut</Badge>}</li>)}</ul>}
              </Panel>
            </Columns>
          </>
        )
      }}
    </RecordView>
  )
}
