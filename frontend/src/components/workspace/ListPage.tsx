import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import type { ReactNode } from 'react'
import { Link, useLocation, useSearchParams } from 'react-router'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { LoadError, Notice } from '@/components/shared/Notice'
import { Pagination } from '@/components/shared/Pagination'
import { Button } from '@/components/ui/Button'
import type { Option } from '@/constants/statuses'
import { usePageMeta } from '@/hooks/usePageMeta'
import { usePageNumber } from '@/hooks/usePageNumber'
import { getPage } from '@/services/request'
import { ListHead } from './ListHead'
import { RowList } from './parts'

interface Filter {
  /** Nom dans l'adresse de la page, et dans l'API. */
  param: string
  api: string
  label: string
  options: Option[]
}

interface ListPageProps<Item> {
  title: string
  help?: string
  url: string
  filters?: Filter[]
  /** Ce que la recherche accepte ; absent, pas de recherche. */
  search?: string
  /** Dossier parent venu d'un lien : { commande: 'order_id' }. */
  scopes?: Record<string, string>
  actions?: ReactNode
  empty: string
  row: (item: Item) => ReactNode
}

export function ListPage<Item extends { id: number }>({ title, help, url, filters = [], search, scopes = {}, actions, empty, row }: ListPageProps<Item>) {
  usePageMeta({ title, noindex: true })
  const page = usePageNumber()
  const { pathname } = useLocation()
  const [params, setParams] = useSearchParams()
  const query = {
    page,
    ...(params.get('q') && { search: params.get('q') }),
    // Une valeur inconnue dans l'adresse est ignorée.
    ...Object.fromEntries(filters.flatMap(({ param, api, options }) => (options.some(([value]) => value === params.get(param)) ? [[api, params.get(param)]] : []))),
    ...Object.fromEntries(Object.entries(scopes).flatMap(([param, api]) => (/^[1-9]\d{0,9}$/.test(params.get(param) ?? '') ? [[api, params.get(param)]] : []))),
  }
  const { data, error, refetch } = useQuery({ queryKey: [url, query], queryFn: () => getPage<Item>(url, query), placeholderData: keepPreviousData })
  const scoped = Object.keys(scopes).some((param) => params.has(param))

  const change = (name: string, value: string) => {
    const next = new URLSearchParams(params)
    next.delete('page')
    if (value) next.set(name, value)
    else next.delete(name)
    setParams(next)
  }

  return (
    <>
      <ListHead title={title} help={help} actions={actions}>
        {(search || filters.length > 0) && (
          <>
          {search && (
            <form
              key={params.get('q')}
              role="search"
              className="flex min-w-0 items-end gap-gutter-xs sm:min-w-64 sm:flex-1"
              onSubmit={(event) => {
                event.preventDefault()
                change('q', String(new FormData(event.currentTarget).get('q')).trim())
              }}
            >
              <div className="min-w-0 flex-1">
                <TextField label="Recherche" name="q" type="search" placeholder={search} defaultValue={params.get('q') ?? ''} />
              </div>
              <Button type="submit" variant="outline" className="min-h-11" aria-label="Rechercher"><Search className="size-4" aria-hidden="true" /></Button>
            </form>
          )}
          {/* Mobile : deux filtres par ligne ; le dernier prend toute la largeur s'il est seul. */}
          <div className="grid grid-cols-2 gap-gutter-md *:min-w-0 max-sm:[&>:last-child:nth-child(odd)]:col-span-2 sm:contents">
            {filters.map(({ param, label, options }) => (
              <SelectField key={param} label={label} className="sm:w-52" value={params.get(param) ?? ''} onChange={({ target }) => change(param, target.value)}>
                <option value="">Tout afficher</option>
                {options.map(([value, name]) => <option key={value} value={value}>{name}</option>)}
              </SelectField>
            ))}
          </div>
          </>
        )}
      </ListHead>
      {scoped && <p className="mb-gutter-lg">Liste limitée à un dossier. <Link to={pathname} className="text-express-orange-text underline">Tout afficher</Link></p>}
      {error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : !data ? (
        <p role="status">Chargement…</p>
      ) : data.total === 0 ? (
        <Notice title={empty} />
      ) : (
        <>
          <RowList>{data.rows.map(row)}</RowList>
          <Pagination
            boxed
            page={page}
            pages={Math.ceil(data.total / data.perPage)}
            link={(next) => {
              const target = new URLSearchParams(params)
              target.set('page', String(next))
              return `${pathname}?${target}`
            }}
          />
        </>
      )}
    </>
  )
}
