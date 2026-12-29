import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Trash2 } from 'lucide-react'
import { useDeferredValue, useState, type FormEvent, type ReactNode } from 'react'
import { FilePicker } from '@/components/forms/FilePicker'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextArea } from '@/components/forms/TextArea'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import type { ButtonVariant } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import type { Option } from '@/constants/statuses'
import { toApiError } from '@/services/apiError'
import { cn } from '@/utils/cn'
import { toBody, type Row } from './formBody'

export interface Field {
  name: string
  label: string
  type?: 'text' | 'textarea' | 'select' | 'lookup' | 'amount' | 'integer' | 'date' | 'checkbox' | 'file' | 'email' | 'tel' | 'url'
  /** Choix de « select ». Une première ligne vide est ajoutée si le champ est facultatif. */
  options?: Option[]
  /** Recherche de « lookup ». */
  search?: (text: string) => Promise<Option[]>
  required?: boolean
  hint?: string
  /** Libellé sans « (facultatif) », quand l'aide de la liste le dit déjà. */
  plain?: boolean
  /** Exemple affiché dans le champ vide. */
  placeholder?: string
  /** Sur toute la largeur. */
  wide?: boolean
}

export interface List {
  name: string
  title: string
  help?: string
  fields: Field[]
  /** Nouvelle ligne ; absente, la liste ne s'allonge pas. */
  blank?: Row
  add?: string
  heading?: (row: Row) => ReactNode
  /** Titre de la ligne à gauche de ses champs sur grand écran. */
  inline?: boolean
  /** Une ligne sans ce champ n'est pas envoyée. */
  skipWithout?: string
}

export interface RecordFormProps<Result> {
  /** Titre des champs : ils ont alors leur carte, et chaque liste la sienne. */
  title?: string
  fields?: Field[]
  lists?: List[]
  initial?: Row
  rows?: Record<string, Row[]>
  label: string
  variant?: ButtonVariant
  submit: (body: Record<string, unknown>, file: File | null) => Promise<Result>
  onDone?: (result: Result) => unknown
  onCancel?: () => void
  /** Calcul en direct, au-dessus du bouton ; à sa gauche quand le formulaire est en cartes. */
  summary?: (values: Row, rows: Record<string, Row[]>) => ReactNode
}

/** Une recherche renvoie au plus 50 choix ; en dessous, la liste est complète. */
const FULL_LIST = 50

function Lookup({ field, label, value, error, onChange }: { field: Field; label: string; value: string; error: string | undefined; onChange: (value: string) => void }) {
  const [text, setText] = useState('')
  const search = useDeferredValue(text.trim())
  const { data } = useQuery({ queryKey: ['lookup', field.name, search], queryFn: () => field.search!(search), staleTime: 30_000, placeholderData: (previous) => previous })
  const { data: all } = useQuery({ queryKey: ['lookup', field.name, ''], queryFn: () => field.search!(''), staleTime: 30_000 })
  const searchable = all !== undefined && all.length >= FULL_LIST
  // Le choix en cours reste visible même s'il ne fait plus partie des résultats.
  const [chosen, setChosen] = useState<Option | null>(null)
  const options = [...(chosen && !data?.some(([id]) => id === chosen[0]) ? [chosen] : []), ...(data ?? [])]

  return (
    <div className="grid gap-gutter-sm">
      {searchable && <TextField type="search" label={`${field.label} : rechercher`} value={text} onChange={({ target }) => setText(target.value)} />}
      <SelectField
        label={label}
        hideLabel={searchable}
        value={value}
        onChange={({ target }) => {
          setChosen(options.find(([id]) => id === target.value) ?? null)
          onChange(target.value)
        }}
      >
        <option value="">{data?.length === 0 ? 'Aucun résultat' : 'À choisir'}</option>
        {options.map(([id, name]) => <option key={id} value={id}>{name}</option>)}
      </SelectField>
      {error && <p role="alert" className="text-body-sm text-error">{error}</p>}
    </div>
  )
}

interface InputProps {
  field: Field
  value: string
  error: string | undefined
  onChange: (value: string) => void
  file: File | null
  onFile: (file: File | null) => void
}

function Input({ field, value, error, onChange, file, onFile }: InputProps) {
  const { type = 'text', options = [], required = false, hint } = field
  const label = required || field.plain || type === 'checkbox' ? field.label : `${field.label} (facultatif)`

  if (type === 'lookup') return <Lookup field={field} label={label} value={value} error={error} onChange={onChange} />
  if (type === 'file') return <FilePicker label={file ? 'Changer' : label} file={file} onChange={onFile} error={error} />
  if (type === 'textarea') return <TextArea label={label} rows={3} placeholder={field.placeholder} value={value} error={error} onChange={({ target }) => onChange(target.value)} />

  if (type === 'checkbox') {
    return (
      <label className="flex min-h-11 items-center gap-gutter-sm">
        <input type="checkbox" className="size-5 accent-primary-navy" checked={value === '1'} onChange={({ target }) => onChange(target.checked ? '1' : '0')} />
        {label}
      </label>
    )
  }

  if (type === 'select') {
    return (
      <div>
        <SelectField label={label} value={value} onChange={({ target }) => onChange(target.value)}>
          {(!required || value === '') && <option value="">{required ? 'À choisir' : '—'}</option>}
          {options.map(([id, name]) => <option key={id} value={id}>{name}</option>)}
        </SelectField>
        {error && <p role="alert" className="mt-gutter-xs text-body-sm text-error">{error}</p>}
      </div>
    )
  }

  return (
    <TextField
      label={label}
      type={type === 'amount' || type === 'integer' ? 'text' : type}
      inputMode={type === 'amount' ? 'decimal' : type === 'integer' ? 'numeric' : undefined}
      value={value}
      error={error}
      placeholder={field.placeholder}
      {...(hint && { hint })}
      onChange={({ target }) => onChange(target.value)}
    />
  )
}

const Section = ({ card, children }: { card: boolean; children: ReactNode }) => (card ? <Card className="min-w-0 sm:p-gutter-xl">{children}</Card> : children)

function Form<Result>({ title, fields = [], lists = [], initial = {}, rows: initialRows = {}, label, variant = 'secondary', submit, onDone, onCancel, summary, onSaved }: RecordFormProps<Result> & { onSaved: (saved: boolean) => void }) {
  const client = useQueryClient()
  const [values, setValues] = useState<Row>(initial)
  const [rows, setRows] = useState(initialRows)
  const [file, setFile] = useState<File | null>(null)
  const [missing, setMissing] = useState<Record<string, string>>({})
  // Position envoyée → position à l'écran, pour placer les erreurs quand des lignes vides sont ignorées.
  const [positions, setPositions] = useState<Record<string, number[]>>({})

  const run = useMutation({
    mutationFn: (body: Record<string, unknown>) => submit(body, file),
    onSuccess: async (result) => {
      await onDone?.(result)
      onSaved(true)
    },
    // Même après un refus : le dossier a pu changer entre-temps.
    onSettled: () => void client.invalidateQueries(),
  })

  const failure = run.error && toApiError(run.error)
  const errors: Record<string, string> = { ...missing }
  const elsewhere: string[] = []
  Object.entries(failure?.fields ?? {}).forEach(([key, message]) => {
    const [name = '', index, column = ''] = key.split('.')
    const list = lists.find((item) => item.name === name)
    if (list && index !== undefined && list.fields.some((field) => field.name === column)) errors[`${name}.${positions[name]?.[Number(index)] ?? index}.${column}`] = message
    else if (fields.some((field) => field.name === key)) errors[key] = message
    else elsewhere.push(message)
  })

  const change = (action: () => void) => {
    onSaved(false)
    setMissing({})
    if (!run.isPending) run.reset()
    action()
  }
  const setRow = (list: string, index: number, name: string, value: string) =>
    change(() => setRows((current) => ({ ...current, [list]: (current[list] ?? []).map((row, position) => (position === index ? { ...row, [name]: value } : row)) })))

  function send(event: FormEvent) {
    event.preventDefault()
    const result = toBody(fields, lists, values, rows)
    setMissing(result.missing)
    setPositions(result.positions)
    if (Object.keys(result.missing).length === 0) run.mutate(result.body)
  }

  const total = summary?.(values, rows)
  const alert = elsewhere.length > 0 ? <FormAlert>{elsewhere.join(' ')}</FormAlert> : failure && Object.keys(failure.fields).length === 0 && <FormAlert>{failure.message}</FormAlert>
  const buttons = (
    <div className="flex flex-wrap items-center gap-gutter-md max-sm:w-full">
      <Button type="submit" variant={variant} className={cn('min-h-11', variant === 'primary' && 'max-sm:w-full')} disabled={run.isPending}>{run.isPending ? 'Envoi…' : label}</Button>
      {onCancel && <Button variant="outline" className="min-h-11" disabled={run.isPending} onClick={onCancel}>Fermer</Button>}
    </div>
  )
  const end = title ? (
    <>
      {alert}
      <div className="flex flex-wrap items-center justify-between gap-gutter-md border-t border-border-subtle pt-gutter-lg">{total}{buttons}</div>
    </>
  ) : <>{total}{alert}{buttons}</>

  return (
    <form noValidate onSubmit={send} className="flex flex-col gap-gutter-lg">
      {fields.length > 0 && (
        <Section card={Boolean(title)}>
          {title && <h2 className="mb-gutter-md font-title text-title-lg text-primary-navy">{title}</h2>}
          <div className="grid items-start gap-gutter-lg sm:grid-cols-2">
            {fields.map((field) => (
              <div key={field.name} className={cn('min-w-0', (field.wide || field.type === 'textarea') && 'sm:col-span-2', field.type === 'checkbox' && 'sm:self-end')}>
                <Input field={field} value={values[field.name] ?? ''} error={errors[field.name]} file={file} onFile={(next) => change(() => setFile(next))} onChange={(value) => change(() => setValues({ ...values, [field.name]: value }))} />
              </div>
            ))}
          </div>
        </Section>
      )}
      {lists.map((list, position) => (
        <Section key={list.name} card={Boolean(title)}>
          <fieldset className="min-w-0">
            <legend className={cn('font-title text-primary-navy', title ? 'text-title-lg' : 'text-title-md')}>{list.title}</legend>
            {list.help && <p className="mt-gutter-xs text-light-on-surface-variant">{list.help}</p>}
            <ul className="mt-gutter-sm divide-y divide-border-subtle">
              {(rows[list.name] ?? []).map((row, index) => (
                // Les lignes n'ont pas d'identifiant ; leurs champs sont tous contrôlés.
                <li key={index} className="flex items-start gap-gutter-sm py-gutter-md">
                  <div className={cn('min-w-0 flex-1', list.inline && 'sm:grid sm:grid-cols-[2fr_3fr] sm:gap-gutter-lg')}>
                    {list.heading && <div className={cn('mb-gutter-sm font-semibold break-words', list.inline && 'sm:mt-gutter-lg')}>{list.heading(row)}</div>}
                    <div className={cn('grid items-start gap-gutter-md', list.inline ? cn('grid-cols-2', list.fields.filter(({ wide }) => !wide).length > 2 && 'sm:grid-cols-4') : 'grid-cols-[repeat(auto-fit,minmax(min(100%,9rem),1fr))]')}>
                      {list.fields.map((field) => (
                        <div key={field.name} className={cn('min-w-0', field.wide && 'col-span-full')}>
                          <Input field={field} value={row[field.name] ?? ''} error={errors[`${list.name}.${index}.${field.name}`]} file={null} onFile={() => {}} onChange={(value) => setRow(list.name, index, field.name, value)} />
                        </div>
                      ))}
                    </div>
                  </div>
                  {list.blank && (
                    <button
                      type="button"
                      aria-label={`Retirer la ligne ${index + 1}`}
                      onClick={() => change(() => setRows({ ...rows, [list.name]: (rows[list.name] ?? []).filter((_, position) => position !== index) }))}
                      className="mt-5 flex size-11 shrink-0 items-center justify-center rounded text-light-on-surface-variant hover:bg-soft-gray hover:text-error focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
                    >
                      <Trash2 className="size-4" aria-hidden="true" />
                    </button>
                  )}
                </li>
              ))}
            </ul>
            {list.blank && (
              <Button variant="outline" className="mt-gutter-sm min-h-11" onClick={() => change(() => setRows({ ...rows, [list.name]: [...(rows[list.name] ?? []), list.blank!] }))}>
                <Plus className="size-4" aria-hidden="true" />
                {list.add ?? 'Ajouter une ligne'}
              </Button>
            )}
          </fieldset>
          {title && position === lists.length - 1 && <div className="mt-gutter-sm flex flex-col gap-gutter-md">{end}</div>}
        </Section>
      ))}
      {!(title && lists.length > 0) && end}
    </form>
  )
}

/** Formulaire décrit par ses champs. Il se recharge quand le dossier change sur le serveur. */
export function RecordForm<Result>(props: RecordFormProps<Result>) {
  const [saved, setSaved] = useState(false)

  return (
    <div>
      <Form key={JSON.stringify([props.initial, props.rows])} {...props} onSaved={setSaved} />
      {saved && <p role="status" className="mt-gutter-sm text-success-green">Enregistré</p>}
    </div>
  )
}
