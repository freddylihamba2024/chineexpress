import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Upload } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import { Link } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Columns, Facts, PageHead, Panel } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { captureImport, listCategories } from '../api/products'
import { decode, download, errorsCsv, MAX_ROWS, readCsv, TEMPLATE, type CsvFile, type CsvRow } from '../csv'
import { MAX_SELECTED, publishUrl } from '../selection'

const back = { to: '/admin/imports', label: 'Imports' }
const lines = (count: number) => `${count} ligne${count > 1 ? 's' : ''}`

const send = ({ name, url, price, currency, minimum, weight, category, description, photos }: CsvRow) =>
  captureImport({
    origin: 'csv',
    source_url: url,
    title: name,
    minimum_order_quantity: minimum || null,
    weight: weight && `${weight} kg`,
    category_id: category?.id ?? null,
    description: description || null,
    images: photos.map((photo) => ({ url: photo })),
    tiers: [{ min_quantity: minimum || null, price, currency }],
  })

function ChooseFile({ onRead }: { onRead: (name: string, file: CsvFile) => void }) {
  const { data: categories, error: failure } = useQuery({ queryKey: ['catalog', 'categories'], queryFn: listCategories })
  const [file, setFile] = useState<File | null>(null)
  const [category, setCategory] = useState('')
  const [separator, setSeparator] = useState('')
  const [error, setError] = useState<string | null>(null)

  const check = async (event: FormEvent) => {
    event.preventDefault()
    if (!file) return setError('Choisissez un fichier CSV.')
    if (!categories) return setError(failure ? toApiError(failure).message : 'Les catégories se chargent encore. Réessayez dans un instant.')
    const result = readCsv(decode(await file.arrayBuffer()), separator, categories, categories.find(({ id }) => String(id) === category) ?? null)
    if (typeof result === 'string') setError(result)
    else onRead(file.name, result)
  }

  return (
    <Panel title="Paramètres de l’import" className="max-w-4xl" help={`Un produit par ligne, ${MAX_ROWS} au plus. Rien n’entre dans le catalogue avant votre relecture.`}>
      <form noValidate onSubmit={(event) => void check(event)} className="flex flex-col gap-gutter-lg">
        <div className="grid gap-gutter-lg sm:grid-cols-2">
          <SelectField label="Catégorie par défaut" value={category} onChange={({ target }) => setCategory(target.value)}>
            <option value="">Selon la colonne du fichier</option>
            {(categories ?? []).map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
          </SelectField>
          <SelectField label="Séparateur de colonnes" value={separator} onChange={({ target }) => setSeparator(target.value)}>
            <option value="">Trouver tout seul</option>
            <option value=";">Point-virgule (;)</option>
            <option value=",">Virgule (,)</option>
          </SelectField>
        </div>
        <div>
          <p className="mb-gutter-xs font-label text-label-md text-dark-text" aria-hidden="true">Fichier CSV à importer</p>
          <label className="flex min-h-11 cursor-pointer flex-wrap items-center justify-between gap-gutter-md rounded-md border border-dashed border-light-on-surface-variant p-gutter-lg hover:bg-soft-gray has-focus-visible:ring-2 has-focus-visible:ring-primary-navy">
            <span className="flex min-w-0 items-center gap-gutter-sm text-primary-navy">
              <Upload className="size-5 shrink-0" aria-hidden="true" />
              <span className="min-w-0 break-all">{file ? file.name : 'Aucun fichier choisi'}</span>
            </span>
            <span className={buttonClass('outline', 'min-h-11 max-sm:w-full')}>Choisir un fichier</span>
            <input
              type="file"
              accept=".csv,text/csv"
              className="sr-only"
              onChange={({ target }) => {
                setError(null)
                setFile(target.files?.[0] ?? null)
                // Permet de choisir à nouveau le même fichier après correction.
                target.value = ''
              }}
            />
          </label>
        </div>
        <p className="text-body-sm text-light-on-surface-variant">
          Colonnes obligatoires : nom, lien, prix. Facultatives : devise (CNY si vide), quantite_min, poids_kg, categorie, description, photo (plusieurs liens séparés par « | »).
        </p>
        {error && <FormAlert>{error}</FormAlert>}
        <div className="flex flex-wrap gap-gutter-md max-sm:*:grow">
          <Button type="submit" className="min-h-11">Vérifier le fichier CSV</Button>
          <Button variant="outline" className="min-h-11" onClick={() => download('modele-import.csv', TEMPLATE)}>Télécharger le modèle CSV</Button>
        </div>
      </form>
    </Panel>
  )
}

const shown = { all: 'Toutes les lignes', errors: 'Lignes en erreur', valid: 'Lignes valides' }

function CheckFile({ file, onCancel }: { file: CsvFile; onCancel: () => void }) {
  const client = useQueryClient()
  const [filter, setFilter] = useState<keyof typeof shown>('all')
  const [sending, setSending] = useState(false)
  /** Réponse du serveur par numéro de ligne : l'import créé, ou la raison du refus. */
  const [results, setResults] = useState<Record<number, { id: number } | { refused: string }>>({})

  const outcome = (row: CsvRow) => results[row.line]
  const reason = (row: CsvRow) => {
    const result = outcome(row)
    return row.errors.join(' · ') || (result && 'refused' in result ? result.refused : '')
  }
  const valid = file.rows.filter((row) => row.errors.length === 0)
  const failed = file.rows.filter((row) => reason(row) !== '')
  const created = valid.flatMap((row) => {
    const result = outcome(row)
    return result && 'id' in result ? [result.id] : []
  })
  const done = !sending && Object.keys(results).length > 0
  const counts = { all: file.rows.length, errors: failed.length, valid: file.rows.length - failed.length }
  const visible = file.rows.filter((row) => filter === 'all' || (filter === 'errors') === (reason(row) !== ''))

  const importAll = async () => {
    setSending(true)
    // Une ligne après l'autre : un refus n'arrête pas les suivantes.
    for (const row of valid) {
      try {
        const { id } = await send(row)
        setResults((current) => ({ ...current, [row.line]: { id } }))
      } catch (error) {
        const { message, fields } = toApiError(error)
        setResults((current) => ({ ...current, [row.line]: { refused: Object.values(fields)[0] ?? message } }))
      }
    }
    setSending(false)
    void client.invalidateQueries({ queryKey: ['admin', 'imports'] })
  }

  return (
    <Columns
      summary={
        <Panel title="Résumé">
          <Facts rows={[['Total', lines(counts.all)], [done ? 'Importées' : 'Valides', lines(done ? created.length : counts.valid)], ['En erreur', lines(counts.errors), counts.errors > 0 && 'negative']]} />
        </Panel>
      }
      aside={
        <Panel title="Actions">
          <div className="flex flex-col gap-gutter-sm">
            {sending ? (
              <p role="status">Import en cours : {Object.keys(results).length} sur {valid.length}. Gardez cette page ouverte.</p>
            ) : done ? (
              <>
                <p role="status">{created.length > 0 ? 'Les produits importés sont à relire.' : 'Aucune ligne n’a pu être importée.'}</p>
                {created.length > 0 && <Link to={publishUrl(created)} className={buttonClass('primary', 'min-h-11')}>{created.length > MAX_SELECTED ? `Publier les ${MAX_SELECTED} premiers` : 'Publier ces produits'}</Link>}
                <Link to="/admin/imports" className={buttonClass('outline', 'min-h-11')}>Voir les imports</Link>
              </>
            ) : (
              <Button className="min-h-11" disabled={valid.length === 0} onClick={() => void importAll()}>{valid.length === 0 ? 'Aucune ligne valide' : `Importer ${valid.length > 1 ? `les ${valid.length} lignes valides` : 'la ligne valide'}`}</Button>
            )}
            {failed.length > 0 && !sending && (
              <Button variant="outline" className="min-h-11" onClick={() => download('lignes-a-corriger.csv', errorsCsv(file, failed.map((row) => ({ cells: row.cells, reason: reason(row) }))))}>
                Télécharger les erreurs (CSV)
              </Button>
            )}
            {!sending && <Button variant="outline" className="min-h-11" onClick={onCancel}>{done ? 'Importer un autre fichier' : 'Choisir un autre fichier'}</Button>}
          </div>
        </Panel>
      }
    >
      <Panel
        title="Aperçu des lignes"
        action={
          <SelectField label="Afficher" value={filter} onChange={({ target }) => setFilter(target.value as keyof typeof shown)}>
            {(Object.keys(shown) as (keyof typeof shown)[]).map((name) => <option key={name} value={name}>{shown[name]} ({counts[name]})</option>)}
          </SelectField>
        }
      >
        {visible.length === 0 ? (
          <p className="text-light-on-surface-variant">Aucune ligne.</p>
        ) : (
          <ul className="divide-y divide-border-subtle">
            {visible.map((row) => {
              const problem = reason(row)
              const result = outcome(row)
              return (
                <li key={row.line} className="flex items-start justify-between gap-gutter-md py-gutter-md">
                  <div className="min-w-0">
                    <p className="font-title text-title-md break-words text-primary-navy">Ligne {row.line} · {row.name || 'Sans nom'}</p>
                    <p className={problem ? 'text-body-sm break-words text-error' : 'text-body-sm break-words text-light-on-surface-variant'}>
                      {problem || [row.category?.name ?? 'Catégorie à choisir', `${row.price.replace('.', ',')} ${row.currency}`, row.weight && `${row.weight.replace('.', ',')} kg`, row.minimum && `min. ${row.minimum}`, row.photos.length === 0 && 'photo manquante'].filter(Boolean).join(' · ')}
                    </p>
                  </div>
                  <span className="shrink-0"><Badge tone={problem ? 'error' : 'success'}>{problem ? 'Erreur' : result ? 'Importée' : 'Valide'}</Badge></span>
                </li>
              )
            })}
          </ul>
        )}
      </Panel>
    </Columns>
  )
}

export function CsvImportPage() {
  usePageMeta({ title: 'Importer un fichier CSV', noindex: true })
  const [read, setRead] = useState<{ name: string; file: CsvFile } | null>(null)

  return (
    <>
      <PageHead title={read ? 'Vérification du fichier CSV' : 'Importer un fichier CSV'} back={back} meta={read && `${read.name} · ${lines(read.file.rows.length)}`} />
      {read ? <CheckFile file={read.file} onCancel={() => setRead(null)} /> : <ChooseFile onRead={(name, file) => setRead({ name, file })} />}
    </>
  )
}
