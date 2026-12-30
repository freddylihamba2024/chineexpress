import type { RoleList } from './types'

export type Level = 'full' | 'partial' | 'assigned' | 'read' | 'none'

/** Regroupement des modules pour le résumé ; un module absent d'ici n'y paraît pas. */
export const areas = [
  { name: 'Ventes et commandes', short: 'Ventes', modules: ['inquiries', 'quotes', 'orders', 'customers', 'support'] },
  { name: 'Paiements et remboursements', short: 'Paiements', modules: ['payments'] },
  { name: 'Achats en Chine', short: 'Achats', modules: ['supplier_quotes', 'purchases', 'suppliers'] },
  { name: 'Expéditions et groupages', short: 'Transport', modules: ['shipments'] },
  { name: 'Produits', short: 'Produits', modules: ['products'] },
  { name: 'Équipe, marges et réglages', short: 'Gestion', modules: ['users', 'roles', 'settings', 'audit', 'profits'] },
]

const isAssigned = (code: string) => code.endsWith('_assigned')

/** Droits réels d'un rôle dans un groupe de modules. */
export function levelOf(granted: string[], modules: string[], catalogue: RoleList['permissions']): Level {
  const codes = catalogue.filter(({ module }) => modules.includes(module)).map(({ code }) => code)
  const held = codes.filter((code) => granted.includes(code))

  if (held.length === 0) return 'none'
  // Voir tout comprend déjà les dossiers assignés.
  if (codes.every((code) => isAssigned(code) || held.includes(code))) return 'full'
  if (held.some(isAssigned) && !held.some((code) => code.endsWith('.view'))) return 'assigned'
  return held.every((code) => code.endsWith('.view') || isAssigned(code)) ? 'read' : 'partial'
}

/** Ce que le rôle fait, en un badge : les domaines où il agit, pas ceux qu'il consulte. */
export function scopeOf(levels: Level[]): { label: string; level: Level } {
  if (levels.every((level) => level === 'full')) return { label: 'Accès complet', level: 'full' }
  const active = areas.filter((_, index) => !['none', 'read'].includes(levels[index]!)).map(({ short }) => short)
  if (active.length === 0) return levels.includes('read') ? { label: 'Lecture seule', level: 'read' } : { label: 'Aucun accès', level: 'none' }
  if (levels.every((level) => level === 'none' || level === 'assigned')) return { label: 'Dossiers assignés', level: 'assigned' }
  if (active.length > 3) return { label: 'Accès étendu', level: 'partial' }
  return { label: active.join(', '), level: 'read' }
}
