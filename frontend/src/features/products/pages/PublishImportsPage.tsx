import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { Notice } from '@/components/shared/Notice'
import { PageState } from '@/components/shared/PageState'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Columns, Facts, PageHead, Panel } from '@/components/workspace/parts'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { formatUsd, toCents } from '@/utils/money'
import { confirmImport, getImport, listCategories, suggestPrices } from '../api/products'
import { cleanNumber, costFor, defaultPhotos, isPrice, priceRows, variantDrafts, variantsToSend } from '../review'
import { readSelection } from '../selection'
import type { Pricing, ProductImport } from '../types'

const back = { to: '/admin/imports', label: 'Imports' }

interface Draft {
  job: ProductImport
  pricing: Pricing
  name: string
  category: string
  summary: string
  price: string
  /** Vrai dès que le prix est saisi à la main : la catégorie ne le recalcule plus. */
  priced: boolean
  result?: 'done' | string
}

/** Tout est chargé en une fois : une mise à jour en arrière-plan effacerait les corrections. */
async function load(ids: number[]) {
  const [categories, ...jobs] = await Promise.all([listCategories(), ...ids.map(getImport)])
  const drafts = await Promise.all(
    jobs.filter(({ status }) => status === 'needs_review').map(async (job): Promise<Draft> => {
      const page = job.extracted ?? {}
      const category = categories.some(({ id }) => id === Number(page.category_id)) ? String(page.category_id) : ''
      const pricing = await suggestPrices(page.tiers ?? [], undefined, category)
      return { job, pricing, name: (page.title ?? '').slice(0, 200), category, summary: (page.description ?? '').slice(0, 500), price: priceRows(pricing, page.minimum_order_quantity)[0]!.unit_price, priced: false }
    }),
  )
  return { categories, drafts, closed: jobs.length - drafts.length }
}

/** Ce qui empêche la publication ; un brouillon demande seulement un nom et un prix lisible. */
function missing({ job, name, category, summary, price }: Draft, publish: boolean): string[] {
  return [
    name.trim() === '' && 'nom',
    price.trim() !== '' && !isPrice(cleanNumber(price)) && 'prix lisible',
    publish && category === '' && 'catégorie',
    publish && summary.trim() === '' && 'résumé',
    publish && (job.extracted?.images ?? []).length === 0 && 'photo',
  ].filter((item) => item !== false)
}

function confirm({ job, pricing, name, category, summary, price }: Draft, publish: boolean) {
  const page = job.extracted ?? {}
  const [first, ...others] = priceRows(pricing, page.minimum_order_quantity)
  const base = cleanNumber(price)
  const description = page.description ?? ''
  const photos = defaultPhotos(page)

  return confirmImport(job.id, {
    name: name.trim(),
    category_id: category,
    brand: '',
    short_description: summary.trim(),
    // Une description plus longue que le résumé est gardée en entier.
    description: description.length > 500 ? description : '',
    weight_kg: page.weight_kg ?? '',
    publish,
    ...(base === '' && { minimum_order_quantity: first!.min_quantity }),
    tiers: base === '' ? [] : [{ min_quantity: first!.min_quantity, unit_price: base }, ...others.filter(({ unit_price }) => toCents(unit_price) < toCents(base))],
    images: photos.map((url) => ({ url })),
    variants: variantsToSend(variantDrafts(page.options), photos),
    attributes: (page.attributes ?? []).map(({ name: label, value }) => ({ name: label, value })),
  })
}

function Products({ initial, categories, closed }: { initial: Draft[]; categories: { id: number; name: string }[]; closed: number }) {
  const client = useQueryClient()
  const can = useCan()
  const [drafts, setDrafts] = useState(initial)
  const [skipped, setSkipped] = useState<number[]>([])
  const [publish, setPublish] = useState(can('products.validate'))
  const [sending, setSending] = useState(false)

  const change = (id: number, values: Partial<Draft>) => setDrafts((current) => current.map((draft) => (draft.job.id === id ? { ...draft, ...values } : draft)))

  const changeCategory = async ({ job }: Draft, category: string) => {
    change(job.id, { category })
    // Sans réponse, le prix affiché reste celui de la marge précédente.
    const pricing = await suggestPrices(job.extracted?.tiers ?? [], undefined, category).catch(() => null)
    if (!pricing) return
    setDrafts((current) =>
      current.map((draft) =>
        draft.job.id === job.id && draft.category === category
          ? { ...draft, pricing, ...(!draft.priced && { price: priceRows(pricing, job.extracted?.minimum_order_quantity)[0]!.unit_price }) }
          : draft,
      ),
    )
  }

  const waiting = drafts.filter(({ job, result }) => result !== 'done' && !skipped.includes(job.id))
  const ready = waiting.filter((draft) => missing(draft, publish).length === 0)
  const done = drafts.filter(({ result }) => result === 'done').length

  const send = async () => {
    setSending(true)
    // Un produit après l'autre : le serveur copie les photos, et un refus n'arrête pas les suivants.
    for (const draft of ready) {
      try {
        await confirm(draft, publish)
        change(draft.job.id, { result: 'done' })
      } catch (error) {
        const { message, fields } = toApiError(error)
        change(draft.job.id, { result: Object.values(fields)[0] ?? message })
      }
    }
    setSending(false)
    void client.invalidateQueries({ queryKey: ['admin'] })
    void client.invalidateQueries({ queryKey: ['catalog'] })
  }

  return (
    <Columns
      aside={
        <Panel title="Paramètres de publication">
          <div className="flex flex-col gap-gutter-md">
            <SelectField label="Statut après import" value={publish ? '1' : ''} disabled={sending} onChange={({ target }) => setPublish(target.value === '1')}>
              {can('products.validate') && <option value="1">Publié immédiatement</option>}
              <option value="">Enregistré en brouillon</option>
            </SelectField>
            <Facts rows={[['Prêts', ready.length], ['À compléter', waiting.length - ready.length], ['Ignorés', skipped.length > 0 && skipped.length], ['Ajoutés au catalogue', done > 0 && done]]} />
            {sending ? (
              <p role="status">Copie des photos et des prix… Gardez cette page ouverte.</p>
            ) : waiting.length === 0 ? (
              <Link to="/admin/produits" className={buttonClass('primary', 'min-h-11')}>Voir les produits</Link>
            ) : (
              <Button className="min-h-11" disabled={ready.length === 0} onClick={() => void send()}>
                {ready.length === 0 ? 'Aucun produit prêt' : `${publish ? 'Publier' : 'Enregistrer'} ${ready.length} produit${ready.length > 1 ? 's' : ''}`}
              </Button>
            )}
            <p className="text-body-sm text-light-on-surface-variant">Les produits à compléter restent dans les imports.</p>
          </div>
        </Panel>
      }
    >
      <Panel
        title={`${drafts.length} produit${drafts.length > 1 ? 's' : ''}`}
        help={['Prix par pièce en USD, hors transport.', initial[0]?.pricing.cny_rate && `Taux : ${String(Number(initial[0].pricing.cny_rate)).replace('.', ',')} CNY pour 1 USD.`, closed > 0 && `${closed} déjà traité${closed > 1 ? 's' : ''}.`].filter(Boolean).join(' ')}
      >
        <ul className="divide-y divide-border-subtle">
          {drafts.map((draft) => {
            const { job, name, category, summary, price, pricing, result } = draft
            const page = job.extracted ?? {}
            const absent = missing(draft, publish)
            const cost = costFor(pricing, String(page.minimum_order_quantity ?? 1))
            const isDone = result === 'done'
            const isSkipped = skipped.includes(job.id)
            return (
              <li key={job.id} className="py-gutter-lg">
                <div className="flex items-start gap-gutter-md">
                  {!isDone && (
                    <label className="flex size-11 shrink-0 items-center justify-center">
                      <input type="checkbox" className="size-5 accent-primary-navy" disabled={sending} checked={!isSkipped} onChange={({ target }) => setSkipped(target.checked ? skipped.filter((id) => id !== job.id) : [...skipped, job.id])} />
                      <span className="sr-only">Inclure {name || `l’import n° ${job.id}`}</span>
                    </label>
                  )}
                  <div className="size-14 shrink-0 overflow-hidden rounded border border-border-subtle"><ProductImage url={page.images?.[0]?.url ?? null} alt="" /></div>
                  <div className="min-w-0 flex-1">
                    <p className="line-clamp-2 font-title text-title-md break-words text-primary-navy">{name || `Import n° ${job.id}`}</p>
                    <p className="text-body-sm text-light-on-surface-variant">{[job.platform, cost && `Coût ${formatUsd(toCents(cost))}`, page.minimum_order_quantity && `min. ${page.minimum_order_quantity}`].filter(Boolean).join(' · ')}</p>
                  </div>
                  <span className="shrink-0"><Badge tone={isDone ? 'success' : isSkipped ? 'muted' : absent.length > 0 ? 'warning' : 'success'}>{isDone ? 'Ajouté' : isSkipped ? 'Ignoré' : absent.length > 0 ? 'À compléter' : 'Prêt'}</Badge></span>
                </div>
                {!isDone && !isSkipped && (
                  <fieldset disabled={sending} className="mt-gutter-md grid min-w-0 items-start gap-gutter-md sm:grid-cols-2">
                    <div className="sm:col-span-2"><TextField label="Nom du produit" maxLength={200} value={name} onChange={({ target }) => change(job.id, { name: target.value })} /></div>
                    <SelectField label="Catégorie" value={category} onChange={({ target }) => void changeCategory(draft, target.value)}>
                      <option value="">À choisir</option>
                      {categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
                    </SelectField>
                    <TextField label="Prix de vente (USD)" inputMode="decimal" hint={price.trim() === '' ? 'Vide : « Prix sur devis ».' : `Marge : ${pricing.margin_percent.replace('.', ',')} %`} value={price} onChange={({ target }) => change(job.id, { price: target.value, priced: true })} />
                    <div className="sm:col-span-2"><TextField label="Résumé" maxLength={500} value={summary} onChange={({ target }) => change(job.id, { summary: target.value })} /></div>
                    {absent.length > 0 && (
                      <p className="text-body-sm font-semibold text-express-orange-text sm:col-span-2">
                        Il manque : {absent.join(', ')}. {absent.includes('photo') && <Link to={`/admin/imports/${job.id}`} className="underline">Ouvrir la relecture</Link>}
                      </p>
                    )}
                    {result && <div className="sm:col-span-2"><FormAlert>{result}</FormAlert></div>}
                  </fieldset>
                )}
              </li>
            )
          })}
        </ul>
      </Panel>
    </Columns>
  )
}

export function PublishImportsPage() {
  usePageMeta({ title: 'Publier plusieurs produits', noindex: true })
  const ids = readSelection(useSearchParams()[0].get('produits'))
  const { data, error, refetch } = useQuery({
    queryKey: ['imports-to-publish', ids],
    queryFn: () => load(ids),
    refetchOnWindowFocus: false,
    refetchOnReconnect: false,
    staleTime: Infinity,
    gcTime: 0,
  })

  if (!data) return <PageState error={error} onRetry={refetch} back={back} />

  return (
    <>
      <PageHead title="Publier plusieurs produits" back={back} />
      {data.drafts.length === 0 ? (
        <Notice title="Aucun produit à publier"><Link to="/admin/imports" className={buttonClass('secondary', 'min-h-11')}>Choisir des imports</Link></Notice>
      ) : (
        <Products initial={data.drafts} categories={data.categories} closed={data.closed} />
      )}
    </>
  )
}
