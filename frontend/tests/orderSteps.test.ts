import { expect, it } from 'vitest'
import { orderSteps } from '@/features/orders/steps'

const created_at = '2026-12-28 10:00:00'
const states = (steps: ReturnType<typeof orderSteps>) => steps.map(({ state }) => state)

it('marque comme faites les étapes précédentes, même sautées', () => {
  const steps = orderSteps({ status: 'shipping', created_at, history: [{ status: 'confirmed', changed_at: '2026-12-29 10:00:00' }, { status: 'shipping', changed_at: '2026-12-30 10:00:00' }] })
  expect(states(steps)).toEqual(['done', 'done', 'done', 'done', 'done', 'current', 'todo', 'todo', 'todo'])
  expect(steps.map(({ date }) => date).slice(0, 3)).toEqual([created_at, '2026-12-29 10:00:00', null])
})

it('garde la dernière étape atteinte pendant une pause', () => {
  const steps = orderSteps({ status: 'on_hold', created_at, history: [{ status: 'confirmed', changed_at: created_at }, { status: 'on_hold', changed_at: created_at }] })
  expect(states(steps).indexOf('current')).toBe(1)
})

it('n’a plus d’étape en cours une fois terminée', () => {
  expect(new Set(states(orderSteps({ status: 'completed', created_at, history: [] })))).toEqual(new Set(['done']))
})
