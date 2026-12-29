import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { PageState } from '@/components/shared/PageState'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHead, Panel } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { listCategories, refreshYuanRate, savePricing, saveYuanRate, suggestPrices } from '../api/products'
import { formatDateTime } from '@/utils/date'
import { cleanNumber } from '../review'
import type { Pricing } from '../types'

const yuan = (rate: string | null) => (rate === null ? '' : String(Number(rate)))

function Forms({ pricing, categories }: { pricing: Pricing; categories: { id: number; name: string }[] }) {
  const client = useQueryClient()
  const [margin, setMargin] = useState(pricing.margin_percent)
  const [rounding, setRounding] = useState(pricing.rounding)
  // « 7.20000000 » → « 7.2 »
  const [rate, setRate] = useState(yuan(pricing.cny_rate))
  const [auto, setAuto] = useState(pricing.auto_rate)
  const [own, setOwn] = useState<Record<number, string>>(Object.fromEntries(pricing.categories.map(({ category_id, margin_percent }) => [category_id, margin_percent])))

  const run = useMutation({
    mutationFn: async () => {
      await savePricing({
        margin_percent: cleanNumber(margin),
        rounding,
        auto_rate: auto ? 1 : 0,
        // Une catégorie désactivée n'est plus affichée, mais garde sa marge.
        categories: Object.entries(own).filter(([, value]) => value.trim() !== '').map(([id, value]) => ({ category_id: Number(id), margin_percent: cleanNumber(value) })),
      })
      // Chaque taux enregistré entre dans l'historique : seulement s'il change.
      if (!auto && cleanNumber(rate) !== '' && cleanNumber(rate) !== yuan(pricing.cny_rate)) await saveYuanRate(cleanNumber(rate))
      if (auto && !pricing.auto_rate) await refreshYuanRate()
    },
    onSettled: () => client.invalidateQueries({ queryKey: ['admin'] }),
  })
  const refresh = useMutation({ mutationFn: refreshYuanRate, onSuccess: () => client.invalidateQueries({ queryKey: ['admin'] }) })
  const error = run.error && toApiError(run.error)
  const submit = (event: FormEvent) => {
    event.preventDefault()
    run.mutate()
  }

  return (
    <form noValidate onSubmit={submit} onChange={() => run.reset()} className="flex max-w-5xl flex-col gap-gutter-lg">
      <Panel title="Taux de change et marge par défaut" help="La marge s’ajoute au prix du fournisseur, hors transport. Elle reste modifiable produit par produit.">
        <div className="grid items-start gap-gutter-lg sm:grid-cols-3">
          <TextField label="Taux appliqué (1 USD en CNY)" inputMode="decimal" readOnly={auto} className="read-only:bg-soft-gray" value={auto ? yuan(pricing.cny_rate) : rate} onChange={({ target }) => setRate(target.value)} />
          <TextField label="Marge par défaut (%)" inputMode="decimal" value={margin} onChange={({ target }) => setMargin(target.value)} />
          <SelectField label="Arrondi des prix, vers le haut" value={rounding} onChange={({ target }) => setRounding(target.value)}>
            {['0.01', '0.05', '0.10', '0.50', '1.00'].map((step) => <option key={step} value={step}>{step.replace('.', ',')} $</option>)}
          </SelectField>
        </div>
        <div className="mt-gutter-md flex flex-wrap items-center gap-x-gutter-lg gap-y-gutter-sm">
          <label className="flex min-h-11 items-center gap-gutter-sm">
            <input
              type="checkbox"
              className="size-5 accent-primary-navy"
              checked={auto}
              onChange={({ target }) => {
                setAuto(target.checked)
                setRate(yuan(pricing.cny_rate))
              }}
            />
            Suivre le taux du jour
          </label>
          {auto && <Button variant="outline" className="min-h-11" disabled={refresh.isPending} onClick={() => refresh.mutate()}>{refresh.isPending ? 'Recherche…' : 'Actualiser maintenant'}</Button>}
        </div>
        <p className="mt-gutter-xs text-body-sm text-light-on-surface-variant">
          {pricing.cny_rate_at ? `Taux du ${formatDateTime(pricing.cny_rate_at)}, ${pricing.cny_source ?? 'saisi à la main'}.` : 'Aucun taux enregistré.'}{' '}
          {auto && <>Vérifié plusieurs fois par jour. <a href="https://www.exchangerate-api.com" target="_blank" rel="noreferrer" className="underline">Rates By Exchange Rate API</a></>}
        </p>
        {refresh.error && <div className="mt-gutter-md"><FormAlert>{toApiError(refresh.error).message}</FormAlert></div>}
      </Panel>
      <Panel title="Marges par catégorie" help="Laissez vide pour garder la marge par défaut.">
        <ul className="divide-y divide-border-subtle border-b border-border-subtle">
          {categories.map(({ id, name }) => {
            const specific = (own[id] ?? '').trim() !== ''
            return (
              <li key={id} className="grid grid-cols-[1fr_8rem] items-center gap-gutter-md py-gutter-md sm:grid-cols-[1fr_12rem]">
                <div className="flex min-w-0 flex-col items-start gap-gutter-xs">
                  <span className="font-title text-title-md break-words text-primary-navy">{name}</span>
                  <Badge tone={specific ? 'neutral' : 'muted'}>{specific ? 'Règle spécifique' : 'Par défaut'}</Badge>
                </div>
                <TextField label="Marge (%)" aria-label={`Marge de ${name} (%)`} inputMode="decimal" placeholder={margin} value={own[id] ?? ''} onChange={({ target }) => setOwn({ ...own, [id]: target.value })} />
              </li>
            )
          })}
        </ul>
        {error && <div className="mt-gutter-lg"><FormAlert>{Object.values(error.fields)[0] ?? error.message}</FormAlert></div>}
        <div className="mt-gutter-lg flex flex-wrap items-center gap-gutter-md">
          <Button type="submit" className="min-h-11 max-sm:w-full" disabled={run.isPending}>Enregistrer les marges et taux</Button>
          {run.isSuccess && <span role="status" className="text-success-green">Enregistré</span>}
        </div>
      </Panel>
    </form>
  )
}

export function PricingPage() {
  usePageMeta({ title: 'Marge et taux', noindex: true })
  const { data, error, refetch } = useQuery({
    queryKey: ['admin', 'pricing'],
    queryFn: async () => {
      const [pricing, categories] = await Promise.all([suggestPrices([]), listCategories()])
      return { pricing, categories }
    },
  })

  return (
    <>
      <PageHead title="Marge et taux" />
      {data ? <Forms {...data} /> : <PageState error={error} onRetry={refetch} back={{ to: '/admin', label: 'Retour' }} />}
    </>
  )
}
