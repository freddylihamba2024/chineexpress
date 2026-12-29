import type { Field, List } from './RecordForm'

export type Row = Record<string, string>

/** Valeurs d'un dossier prêtes pour un formulaire ; null devient vide. */
export const toRow = (source: object, names: string[]): Row =>
  Object.fromEntries(names.map((name) => [name, String((source as Record<string, unknown>)[name] ?? '')]))

const REQUIRED = 'À remplir.'

function clean({ type }: Field, value: string): string {
  const text = value.trim()
  return type === 'amount' || type === 'integer' ? text.replace(/\s/g, '').replace(',', '.') : text
}

/** Champs vides omis (l'API les lit comme « sans valeur »), virgules acceptées dans les montants, lignes vides ignorées. */
export function toBody(fields: Field[], lists: List[], values: Row, rows: Record<string, Row[]>) {
  const missing: Record<string, string> = {}
  const positions: Record<string, number[]> = {}

  const read = (columns: Field[], source: Row, prefix: string) => {
    // Une valeur sans champ (identifiant de l'article…) est envoyée telle quelle.
    const result: Record<string, unknown> = Object.fromEntries(Object.entries(source).filter(([name, value]) => value !== '' && !columns.some((field) => field.name === name)))
    columns.forEach((field) => {
      if (field.type === 'file') return
      const value = clean(field, source[field.name] ?? '')
      if (field.type === 'checkbox') result[field.name] = value === '1' ? 1 : 0
      else if (value !== '') result[field.name] = value
      else if (field.required) missing[prefix + field.name] = REQUIRED
    })
    return result
  }

  const body = read(fields, values, '')

  lists.forEach(({ name, fields: columns, skipWithout }) => {
    const kept = (rows[name] ?? []).map((row, index) => ({ row, index })).filter(({ row }) => skipWithout === undefined || (row[skipWithout] ?? '').trim() !== '')
    positions[name] = kept.map(({ index }) => index)
    body[name] = kept.map(({ row, index }) => read(columns, row, `${name}.${index}.`))
  })

  return { body, missing, positions }
}
