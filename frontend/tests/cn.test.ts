import { expect, it } from 'vitest'
import { cn } from '@/utils/cn'

it('conserve la taille et la couleur d’un texte', () => {
  expect(cn('text-title-md', 'text-primary-navy')).toBe('text-title-md text-primary-navy')
})

it('laisse la dernière classe l’emporter', () => {
  expect(cn('p-gutter-lg text-body-sm', 'p-gutter-xl text-body-md')).toBe('p-gutter-xl text-body-md')
})
