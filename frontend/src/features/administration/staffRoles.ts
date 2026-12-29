import type { Field } from '@/components/workspace/RecordForm'
import { get } from '@/services/request'
import type { Role, RoleList } from './types'

/** Seul un super administrateur gère ces rôles. */
const PROTECTED = ['SUPER_ADMIN', 'ADMIN']

export const rolesQuery = { queryKey: ['/admin/roles'], queryFn: () => get<RoleList>('/admin/roles') }

export const canManage = (target: string[], mine: string[]) => mine.includes('SUPER_ADMIN') || !target.some((code) => PROTECTED.includes(code))

export const roleFields = (roles: Role[], mine: string[]): Field[] =>
  roles.filter(({ code }) => canManage([code], mine)).map(({ code, name }) => ({ name: code, label: name, type: 'checkbox' }))

/** Sépare les cases cochées des autres champs du formulaire. */
export function withRoles(body: Record<string, unknown>, roles: Role[]) {
  const codes = roles.map(({ code }) => code)
  return { ...Object.fromEntries(Object.entries(body).filter(([name]) => !codes.includes(name))), roles: codes.filter((code) => body[code] === 1) }
}
