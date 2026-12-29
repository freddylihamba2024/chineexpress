import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { BackLink } from '@/components/shared/BackLink'
import { PageState } from '@/components/shared/PageState'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { ListHead } from '@/components/workspace/ListHead'
import { PageHead } from '@/components/workspace/parts'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { put } from '@/services/request'
import { cn } from '@/utils/cn'
import { areas, levelOf, scopeOf, type Level } from '../rights'
import { rolesQuery } from '../staffRoles'
import type { Role, RoleList } from '../types'

const modules: Record<string, string> = {
  inquiries: 'Demandes', supplier_quotes: 'Propositions des fournisseurs', quotes: 'Devis', orders: 'Commandes', payments: 'Paiements', purchases: 'Achats',
  shipments: 'Expéditions', products: 'Produits', suppliers: 'Fournisseurs', customers: 'Clients', support: 'Messages', users: 'Équipe', roles: 'Rôles', settings: 'Réglages', audit: 'Journal', profits: 'Gain des commandes',
}

/** Les rôles non affichés restent en place : leurs cases déjà modifiées ne sont pas perdues. */
function RoleCard({ role, permissions, canEdit, hidden }: { role: Role; permissions: RoleList['permissions']; canEdit: boolean; hidden: boolean }) {
  const client = useQueryClient()
  const [chosen, setChosen] = useState(role.permissions)
  const editable = canEdit && role.editable
  const save = useMutation({ mutationFn: () => put(`/admin/roles/${role.id}/permissions`, { permissions: chosen }), onSettled: () => void client.invalidateQueries() })
  const groups = [...new Set(permissions.map(({ module }) => module))].map((module) => ({ module, items: permissions.filter((item) => item.module === module) }))

  return (
    <Card className={cn('p-gutter-lg sm:p-gutter-xl', hidden && 'hidden')}>
      <h2 className="font-title text-title-lg text-primary-navy">Droits d’accès : {role.name}</h2>
      <p className="mt-gutter-xs text-light-on-surface-variant">{[role.description, `${role.permissions.length} permissions sur ${permissions.length}`, canEdit && !role.editable && 'Ce rôle ne peut pas être modifié'].filter(Boolean).join(' · ')}</p>
      <form
        className="mt-gutter-md flex flex-col gap-gutter-lg"
        onSubmit={(event) => {
          event.preventDefault()
          save.mutate()
        }}
      >
        <div className="divide-y divide-border-subtle border-b border-border-subtle">
          {groups.map(({ module, items }) => (
            <fieldset key={module} disabled={!editable} className="grid min-w-0 gap-x-gutter-lg py-gutter-md md:grid-cols-[200px_1fr]">
              {/* Une légende ne se place pas dans une grille : elle est lue, et le titre est affiché. */}
              <legend className="sr-only">{modules[module] ?? module}</legend>
              <p aria-hidden="true" className="font-title text-title-md text-primary-navy md:py-gutter-md">{modules[module] ?? module}</p>
              <div className="grid gap-x-gutter-lg sm:grid-cols-2">
                {items.map(({ code, name }) => (
                  <label key={code} className="flex min-h-11 items-center gap-gutter-sm">
                    <input
                      type="checkbox"
                      className="size-5 shrink-0 accent-primary-navy"
                      checked={chosen.includes(code)}
                      onChange={({ target }) => {
                        save.reset()
                        setChosen(target.checked ? [...chosen, code] : chosen.filter((item) => item !== code))
                      }}
                    />
                    {name}
                  </label>
                ))}
              </div>
            </fieldset>
          ))}
        </div>
        {save.error && <FormAlert>{toApiError(save.error).message}</FormAlert>}
        {editable && (
          <div className="flex items-center gap-gutter-md">
            <Button type="submit" className="min-h-11" disabled={save.isPending}>Enregistrer les permissions</Button>
            {save.isSuccess && <span role="status" className="text-success-green">Enregistré</span>}
          </div>
        )}
      </form>
    </Card>
  )
}

const looks: Record<Level, { label: string; tone: 'success' | 'neutral' | 'warning' | 'muted' }> = {
  full: { label: 'Complet', tone: 'success' },
  partial: { label: 'Partiel', tone: 'warning' },
  assigned: { label: 'Dossiers assignés', tone: 'warning' },
  read: { label: 'Lecture', tone: 'neutral' },
  none: { label: 'Aucun', tone: 'muted' },
}

function Summary({ data }: { data: RoleList }) {
  const roles = data.roles.map((role) => ({ ...role, levels: areas.map(({ modules }) => levelOf(role.permissions, modules, data.permissions)) }))

  return (
    <div className="flex flex-col gap-gutter-lg">
      <ul className="grid gap-gutter-lg md:grid-cols-2">
        {roles.map(({ id, name, description, member_count, levels }) => {
          const scope = scopeOf(levels)
          return (
            <li key={id}>
              <Card className="h-full p-gutter-lg sm:p-gutter-xl">
                <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
                  <h2 className="font-title text-title-lg text-primary-navy">{name}</h2>
                  <Badge tone={looks[scope.level].tone}>{scope.label}</Badge>
                </div>
                <p className="mt-gutter-sm text-light-on-surface-variant">{[`${member_count} ${member_count > 1 ? 'membres actifs' : 'membre actif'}`, description].filter(Boolean).join(' · ')}</p>
              </Card>
            </li>
          )
        })}
      </ul>
      {/* Mobile : les cartes suffisent, le détail se lit dans les permissions. */}
      <Card className="hidden min-w-0 p-gutter-xl md:block">
        <h2 className="font-title text-title-lg text-primary-navy">Résumé des droits par module</h2>
        <div className="mt-gutter-md overflow-x-auto">
          <table className="w-full min-w-[720px] text-left">
            <thead>
              <tr className="border-b border-border-subtle text-label-md text-light-on-surface-variant">
                <th scope="col" className="py-gutter-sm pr-gutter-md font-label">Module</th>
                {roles.map(({ id, name }) => <th key={id} scope="col" className="px-gutter-sm py-gutter-sm font-label">{name}</th>)}
              </tr>
            </thead>
            <tbody className="divide-y divide-border-subtle">
              {areas.map(({ name }, index) => (
                <tr key={name}>
                  <th scope="row" className="py-gutter-md pr-gutter-md font-label text-label-lg text-primary-navy">{name}</th>
                  {roles.map(({ id, levels }) => {
                    const look = looks[levels[index]!]
                    return <td key={id} className="px-gutter-sm py-gutter-md"><Badge tone={look.tone}>{look.label}</Badge></td>
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  )
}

export function RolesPage() {
  usePageMeta({ title: 'Rôles', noindex: true })
  const can = useCan()
  const { data, error, refetch } = useQuery(rolesQuery)
  const [params, setParams] = useSearchParams()

  if (!data) return <PageState error={error} onRetry={refetch} back={{ to: '/admin', label: 'Tableau de bord' }} />

  const asked = params.get('role')
  const shown = data.roles.find(({ id }) => String(id) === asked)?.id

  if (shown === undefined) {
    return (
      <>
        <PageHead title="Rôles et permissions" meta="Chaque personne a les permissions de tous ses rôles.">
          {data.roles[0] && <Link to={`?role=${(data.roles.find(({ editable }) => editable) ?? data.roles[0]).id}`} className={buttonClass('primary', 'min-h-11')}>{can('roles.update') ? 'Modifier les permissions' : 'Voir les permissions'}</Link>}
        </PageHead>
        <Summary data={data} />
      </>
    )
  }

  return (
    <>
      <BackLink to="/admin/roles">Résumé des droits</BackLink>
      <ListHead title="Permissions par rôle" help="Chaque personne a les permissions de tous ses rôles.">
        <SelectField label="Rôle affiché" className="sm:w-64" value={shown} onChange={({ target }) => setParams({ role: target.value }, { replace: true })}>
          {data.roles.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
        </SelectField>
      </ListHead>
      {data.roles.map((role) => <RoleCard key={role.id} role={role} permissions={data.permissions} canEdit={can('roles.update')} hidden={role.id !== shown} />)}
    </>
  )
}
