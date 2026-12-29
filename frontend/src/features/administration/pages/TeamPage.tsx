import { useQuery } from '@tanstack/react-query'
import { Action } from '@/components/workspace/Action'
import { ListPage } from '@/components/workspace/ListPage'
import { RowCard, StatusBadge } from '@/components/workspace/parts'
import { accountStatuses, statusOptions } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { useSession } from '@/features/auth/hooks/useSession'
import { post, put } from '@/services/request'
import { formatDateTime } from '@/utils/date'
import { canManage, roleFields, rolesQuery, withRoles } from '../staffRoles'
import type { User } from '../types'

export function TeamPage() {
  const can = useCan()
  const { data: me } = useSession()
  const { data } = useQuery({ ...rolesQuery, enabled: can('roles.view') })
  const roles = data?.roles ?? []
  const mine = me?.roles ?? []
  const nameOf = (code: string) => roles.find((role) => role.code === code)?.name ?? code

  return (
    <ListPage<User>
      title="Équipe"
      help="Comptes internes et partenaires en Chine."
      url="/admin/users"
      search="Nom, téléphone ou e-mail"
      filters={[
        { param: 'statut', api: 'status', label: 'Statut', options: statusOptions(accountStatuses) },
        { param: 'role', api: 'role', label: 'Rôle', options: roles.map(({ code, name }) => [code, name]) },
      ]}
      actions={
        can('users.create') && roles.length > 0 && (
          <Action
            open="Inviter une personne"
            openVariant="primary"
            question="Elle reçoit un code par e-mail pour choisir son mot de passe."
            label="Inviter"
            fields={[
              { name: 'first_name', label: 'Prénom', required: true },
              { name: 'last_name', label: 'Nom', required: true },
              { name: 'phone', label: 'Téléphone', type: 'tel', required: true, hint: 'Avec l’indicatif : +243…' },
              { name: 'email', label: 'E-mail', type: 'email', required: true },
              ...roleFields(roles, mine),
            ]}
            submit={(body) => post('/admin/users', withRoles(body, roles))}
          />
        )
      }
      empty="Aucun compte"
      row={(user) => {
        const managed = can('users.update') && user.id !== me?.id && canManage(user.roles, mine)
        return (
          <RowCard
            key={user.id}
            title={`${user.first_name} ${user.last_name}${user.id === me?.id ? ' (vous)' : ''}`}
            detail={user.roles.map(nameOf).join(', ')}
            lines={[user.email, user.phone, user.last_login_at ? `Vu le ${formatDateTime(user.last_login_at)}` : 'Jamais connecté']}
            badges={<StatusBadge of={accountStatuses} value={user.status} />}
          >
            {managed && (
              <>
                {roles.length > 0 && (
                  <Action
                    open="Changer les rôles"
                    label="Enregistrer"
                    fields={roleFields(roles, mine)}
                    initial={Object.fromEntries(user.roles.map((code) => [code, '1']))}
                    submit={(body) => put(`/admin/users/${user.id}/roles`, withRoles(body, roles))}
                  />
                )}
                {user.status === 'active' && <Action open="Suspendre" openVariant="danger" question={`${user.first_name} sera déconnecté(e) et n’aura plus accès à l’administration.`} label="Oui, suspendre" variant="danger" submit={() => put(`/admin/users/${user.id}/status`, { status: 'suspended' })} />}
                {(user.status === 'suspended' || user.status === 'closed') && <Action open="Réactiver" question="Rendre l’accès à cette personne ?" label="Oui, réactiver" submit={() => put(`/admin/users/${user.id}/status`, { status: 'active' })} />}
              </>
            )}
          </RowCard>
        )
      }}
    />
  )
}
