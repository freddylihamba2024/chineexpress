import type { CurrentUser } from './types'

/** Permissions du partenaire Chine : elles n'ouvrent pas l'administration. */
const PARTNER = ['inquiries.view_assigned', 'supplier_quotes.create', 'purchases.view_assigned', 'purchases.update_assigned']

export type Space = '/admin' | '/partenaire' | '/compte'

/** Espace de travail de cet utilisateur. */
export function homeOf({ permissions }: Pick<CurrentUser, 'permissions'>): Space {
  if (permissions.some((permission) => !PARTNER.includes(permission))) return '/admin'
  return permissions.length > 0 ? '/partenaire' : '/compte'
}
