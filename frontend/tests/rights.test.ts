import { expect, it } from 'vitest'
import { areas, levelOf, scopeOf } from '@/features/administration/rights'

const catalogue = ['inquiries.view', 'inquiries.view_assigned', 'inquiries.update', 'payments.view', 'payments.validate', 'purchases.view', 'purchases.view_assigned', 'purchases.update_assigned', 'shipments.view', 'products.view', 'settings.view']
  .map((code) => ({ code, name: code, module: code.split('.')[0]! }))
const levels = (granted: string[]) => areas.map(({ modules }) => levelOf(granted, modules, catalogue))

it('résume les droits réels de chaque rôle', () => {
  expect(levels(['inquiries.view', 'inquiries.update', 'payments.view', 'shipments.view'])).toEqual(['full', 'read', 'none', 'full', 'none', 'none'])
  expect(levels(['inquiries.view', 'payments.validate'])).toEqual(['read', 'partial', 'none', 'none', 'none', 'none'])
  expect(levels(['inquiries.view_assigned', 'purchases.view_assigned', 'purchases.update_assigned'])).toEqual(['assigned', 'none', 'assigned', 'none', 'none', 'none'])
})

it('ne parle d’accès complet que si tout est accordé', () => {
  expect(scopeOf(levels(catalogue.map(({ code }) => code))).label).toBe('Accès complet')
  expect(scopeOf(levels(['inquiries.view'])).label).toBe('Lecture seule')
  expect(scopeOf(levels(['inquiries.view', 'payments.validate'])).label).toBe('Paiements')
  expect(scopeOf(levels(['inquiries.view_assigned', 'purchases.update_assigned'])).label).toBe('Dossiers assignés')
  expect(scopeOf(levels([])).label).toBe('Aucun accès')
})
