import type { FieldValues, Path, UseFormReturn } from 'react-hook-form'
import { toApiError } from '@/services/apiError'

/** Place les erreurs de l'API sous les champs connus (« tiers.1.unit_price » pour une liste), sinon en tête de formulaire. */
export function applyApiError<Values extends FieldValues>(form: UseFormReturn<Values>, error: unknown): void {
  const { fields, message } = toApiError(error)
  const known = Object.entries(fields).filter(([name]) => name.split('.')[0]! in form.getValues())

  if (known.length === 0) {
    form.setError('root', { message: Object.values(fields)[0] ?? message })
    return
  }

  known.forEach(([name, text], index) => {
    form.setError(name as Path<Values>, { message: text }, { shouldFocus: index === 0 })
  })
}
