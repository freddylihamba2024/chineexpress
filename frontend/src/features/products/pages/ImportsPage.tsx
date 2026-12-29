import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import { useState } from 'react'
import { Link, useLocation, useSearchParams } from 'react-router'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { ListHead } from '@/components/workspace/ListHead'
import { RowCard, RowList } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { formatDateTime } from '@/utils/date'
import { listImports } from '../api/products'
import { sourcePrice } from '../review'
import { MAX_SELECTED, publishUrl } from '../selection'
import { importStatus } from '../status'
import type { ImportStatus } from '../types'

const filters: Record<string, { label: string; status?: ImportStatus }> = {
  a_relire: { label: 'À relire', status: 'needs_review' },
  ajoutes: { label: 'Ajoutés', status: 'completed' },
  rejetes: { label: 'Rejetés', status: 'failed' },
  tous: { label: 'Tous' },
}

const origins = { extension: 'Extension Chrome', csv: 'Fichier CSV' }

export function ImportsPage() {
  usePageMeta({ title: 'Imports', noindex: true })
  const page = usePageNumber()
  const [params, setParams] = useSearchParams()
  const { state } = useLocation() as { state: { text: string; slug?: string } | null }
  const asked = params.get('statut') ?? ''
  const filter = Object.hasOwn(filters, asked) ? asked : 'a_relire'
  const status = filters[filter]!.status
  const wanted = params.get('origine') ?? ''
  const origin = Object.hasOwn(origins, wanted) ? wanted : ''
  const search = params.get('q') ?? ''
  /** Gardés d'une page à l'autre, tant qu'on reste sur cette liste. */
  const [selected, setSelected] = useState<number[]>([])

  const change = (name: string, value: string) => {
    const next = new URLSearchParams(params)
    next.delete('page')
    if (value) next.set(name, value)
    else next.delete(name)
    setParams(next)
  }
  const { data, error, refetch } = useQuery({
    queryKey: ['admin', 'imports', { page, status, origin, search }],
    queryFn: () => listImports({ page, ...(status && { status }), ...(origin && { origin }), ...(search && { search }) }),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <ListHead title="Imports" help="Produits lus par l’extension Chrome ou un fichier CSV, à relire avant le catalogue." actions={<div className="flex flex-wrap gap-gutter-sm max-sm:w-full max-sm:*:grow"><Link to="/admin/trouver" className={buttonClass('outline', 'min-h-11')}>Trouver des produits</Link><Link to="/admin/imports/csv" className={buttonClass('primary', 'min-h-11')}>Nouvel import CSV</Link></div>}>
        <form
          key={search}
          role="search"
          className="flex min-w-0 items-end gap-gutter-xs sm:min-w-64 sm:flex-1"
          onSubmit={(event) => {
            event.preventDefault()
            change('q', String(new FormData(event.currentTarget).get('q')).trim())
          }}
        >
          <div className="min-w-0 flex-1"><TextField label="Recherche" name="q" type="search" placeholder="Produit, lien ou auteur" defaultValue={search} /></div>
          <Button type="submit" variant="outline" className="min-h-11" aria-label="Rechercher"><Search className="size-4" aria-hidden="true" /></Button>
        </form>
        <div className="grid grid-cols-2 gap-gutter-md *:min-w-0 sm:contents">
          <SelectField label="Source" className="sm:w-48" value={origin} onChange={({ target }) => change('origine', target.value)}>
            <option value="">Toutes les sources</option>
            {Object.entries(origins).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
          </SelectField>
          <SelectField label="Statut" className="sm:w-40" value={filter} onChange={({ target }) => change('statut', target.value)}>
            {Object.entries(filters).map(([value, { label }]) => <option key={value} value={value}>{label}</option>)}
          </SelectField>
        </div>
      </ListHead>
      {state?.text && (
        <p role="status" className="mb-gutter-lg rounded bg-success-container p-gutter-md text-on-success-container">
          {state.text} {state.slug && <Link to={`/produits/${state.slug}`} className="font-semibold underline">Voir dans la boutique</Link>}
        </p>
      )}
      {selected.length > 0 && (
        <div role="status" className="mb-gutter-lg flex flex-wrap items-center gap-gutter-md rounded-md border border-primary-navy bg-pure-white p-gutter-lg max-sm:[&>a]:grow max-sm:[&>button]:grow">
          <p className="mr-auto font-semibold text-primary-navy max-sm:w-full">{selected.length} produit{selected.length > 1 && 's'} sélectionné{selected.length > 1 && 's'}{selected.length >= MAX_SELECTED && ' (maximum)'}</p>
          <Button variant="outline" className="min-h-11" onClick={() => setSelected([])}>Tout désélectionner</Button>
          <Link to={publishUrl(selected)} className={buttonClass('secondary', 'min-h-11')}>Publier la sélection</Link>
        </div>
      )}
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title={search || origin ? 'Aucun résultat' : status === 'needs_review' ? 'Rien à relire' : 'Aucun import'}>
          <p className="max-w-prose text-light-on-surface-variant">
            Ouvrez un produit chez un fournisseur, puis cliquez sur l’extension « Chine Express Import ». Vous pouvez aussi importer un fichier CSV.
          </p>
        </Notice>
      ) : (
        <>
          <RowList>
            {data.rows.map(({ id, source_url, platform, status: current, extracted, product_name, created_at, requested_by }) => (
              <RowCard
                key={id}
                title={product_name ?? extracted?.title ?? source_url}
                image={extracted?.images?.[0]?.url ?? null}
                lines={[extracted?.origin === 'csv' ? `${platform} (CSV)` : platform, sourcePrice(extracted?.tiers?.[0]), requested_by && `Importé par ${requested_by}`, formatDateTime(created_at)]}
                alert={current === 'needs_review' && (extracted?.images ?? []).length === 0 && 'Photo manquante'}
                badges={<Badge tone={importStatus[current].tone}>{importStatus[current].label}</Badge>}
              >
                {current === 'needs_review' && (
                  <label className="flex min-h-11 items-center gap-gutter-sm">
                    <input
                      type="checkbox"
                      className="size-5 accent-primary-navy"
                      checked={selected.includes(id)}
                      disabled={!selected.includes(id) && selected.length >= MAX_SELECTED}
                      onChange={({ target }) => setSelected(target.checked ? [...selected, id] : selected.filter((item) => item !== id))}
                    />
                    Choisir<span className="sr-only"> {extracted?.title ?? source_url}</span>
                  </label>
                )}
                {current === 'needs_review' && (
                  <Link to={`/admin/imports/${id}`} className={buttonClass('primary', 'min-h-11')}>
                    Relire<span className="sr-only"> {extracted?.title ?? source_url}</span>
                  </Link>
                )}
              </RowCard>
            ))}
          </RowList>
          <Pagination boxed page={page} pages={Math.ceil(data.total / data.perPage)} link={(next) => `/admin/imports?${new URLSearchParams({ statut: filter, ...(origin && { origine: origin }), ...(search && { q: search }), page: String(next) })}`} />
        </>
      )}
    </>
  )
}
