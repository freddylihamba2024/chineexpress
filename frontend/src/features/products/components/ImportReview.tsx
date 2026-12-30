import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Plus, Trash2 } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { useFieldArray, useForm, useWatch } from 'react-hook-form'
import { Link, useNavigate } from 'react-router'
import { z } from 'zod'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextArea } from '@/components/forms/TextArea'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Columns, Facts, Panel } from '@/components/workspace/parts'
import { toApiError } from '@/services/apiError'
import { formatUsd, toCents } from '@/utils/money'
import { confirmImport, rejectImport, suggestPrices } from '../api/products'
import { cleanNumber, costFor, defaultPhotos, MAX_PHOTOS, photosOf, priceRows, variantDrafts, variantsToSend } from '../review'
import type { Pricing, ProductImport } from '../types'
import { PhotoPicker } from './PhotoPicker'

const price = z.string().transform(cleanNumber).pipe(z.string().regex(/^(?=.*[1-9])\d{1,10}(\.\d{1,2})?$/, 'Prix invalide.'))

const schema = z.object({
  name: z.string().trim().min(1, 'Indiquez le nom.').max(200, '200 caractères au plus.'),
  category_id: z.string(),
  brand: z.string().trim().max(120, '120 caractères au plus.'),
  short_description: z.string().trim().max(500, '500 caractères au plus.'),
  description: z.string().trim().max(20_000, 'Description trop longue.'),
  weight_kg: z.string().transform(cleanNumber).pipe(z.string().regex(/^((?=.*[1-9])\d{1,7}(\.\d{1,3})?)?$/, 'Poids invalide.')),
  tiers: z.array(z.object({ min_quantity: z.string().regex(/^[1-9]\d{0,8}$/, 'Quantité invalide.'), unit_price: price.or(z.literal('')) })),
  variants: z.array(z.object({ name: z.string().trim().min(1, 'Indiquez le nom.').max(160, '160 caractères au plus.'), image_url: z.string() })),
  attributes: z.array(z.object({ name: z.string().trim().min(1, 'À remplir.').max(100, 'Trop long.'), value: z.string().trim().min(1, 'À remplir.').max(255, 'Trop long.') })),
})

function Block({ title, help, children }: { title: string; help?: string; children: ReactNode }) {
  return (
    <Card className="p-gutter-xl">
      <section>
        <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
        {help && <p className="mt-gutter-xs text-light-on-surface-variant">{help}</p>}
        <div className="mt-gutter-lg">{children}</div>
      </section>
    </Card>
  )
}

function RemoveButton({ label, onClick }: { label: string; onClick: () => void }) {
  return (
    <button
      type="button"
      aria-label={label}
      onClick={onClick}
      className="flex size-11 shrink-0 items-center justify-center rounded text-light-on-surface-variant hover:bg-soft-gray hover:text-error focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
    >
      <Trash2 className="size-4" aria-hidden="true" />
    </button>
  )
}

interface ImportReviewProps {
  job: ProductImport
  suggested: Pricing
  categories: { id: number; name: string }[]
  canPublish: boolean
}

/** Relecture d'un import : tout est corrigé ici avant d'entrer dans le catalogue. */
export function ImportReview({ job, suggested, categories, canPublish }: ImportReviewProps) {
  const page = job.extracted ?? {}
  const client = useQueryClient()
  const navigate = useNavigate()
  const allPhotos = photosOf(page)
  const [photos, setPhotos] = useState(() => defaultPhotos(page))
  const [pricing, setPricing] = useState(suggested)
  const [margin, setMargin] = useState(suggested.margin_percent)
  const [rejecting, setRejecting] = useState(false)

  const form = useForm({
    resolver: zodResolver(schema),
    defaultValues: {
      name: (page.title ?? '').slice(0, 200),
      category_id: categories.some(({ id }) => id === Number(page.category_id)) ? String(page.category_id) : '',
      brand: '',
      short_description: '',
      description: page.description ?? '',
      weight_kg: page.weight_kg ?? '',
      tiers: priceRows(suggested, page.minimum_order_quantity),
      variants: variantDrafts(page.options),
      attributes: (page.attributes ?? []).map(({ name, value }) => ({ name, value })),
    },
  })
  const { errors, isSubmitting } = form.formState
  const tiers = useFieldArray({ control: form.control, name: 'tiers' })
  const variants = useFieldArray({ control: form.control, name: 'variants' })
  const attributes = useFieldArray({ control: form.control, name: 'attributes' })
  const typed = useWatch({ control: form.control, name: 'tiers' })

  const leave = async (message: { text: string; slug?: string }) => {
    await client.invalidateQueries({ queryKey: ['admin'] })
    void client.invalidateQueries({ queryKey: ['catalog'] })
    await navigate('/admin/imports', { state: message })
  }

  const recalculate = useMutation({
    mutationFn: (percent: string) => suggestPrices(page.tiers ?? [], cleanNumber(percent)),
    onSuccess: (result) => {
      setPricing(result)
      tiers.replace(priceRows(result, page.minimum_order_quantity))
    },
  })
  /** Chaque catégorie peut avoir sa marge ; des prix déjà corrigés à la main ne sont pas remplacés. */
  const applyCategory = (category: string) => {
    const next = suggested.categories.find(({ category_id }) => String(category_id) === category)?.margin_percent ?? suggested.margin_percent
    if (next === margin) return
    setMargin(next)
    const untouched = JSON.stringify(form.getValues('tiers')) === JSON.stringify(priceRows(pricing, page.minimum_order_quantity))
    if (untouched && (page.tiers ?? []).length > 0) recalculate.mutate(next)
  }
  const reject = useMutation({
    mutationFn: () => rejectImport(job.id, 'Rejeté à la relecture'),
    onSuccess: () => leave({ text: 'Import rejeté.' }),
  })

  const save = (publish: boolean) =>
    form.handleSubmit(async ({ tiers: rows, ...values }) => {
      const empty = rows.findIndex(({ unit_price }) => unit_price === '')
      // Une seule ligne sans prix : produit « Prix sur devis ».
      if (empty >= 0 && rows.length > 1) {
        form.setError(`tiers.${empty}.unit_price`, { message: 'Indiquez le prix ou retirez la ligne.' }, { shouldFocus: true })
        return
      }

      try {
        const product = await confirmImport(job.id, {
          ...values,
          publish,
          ...(empty === 0 && { minimum_order_quantity: rows[0]!.min_quantity }),
          tiers: empty === 0 ? [] : rows,
          images: photos.map((url) => ({ url })),
          variants: variantsToSend(values.variants, photos),
        })
        const missing = photos.length - product.images.length
        const text = `« ${product.name} » est ${publish ? 'publié' : 'enregistré en brouillon'}.${missing > 0 ? ` ${missing} photo${missing > 1 ? 's n’ont' : ' n’a'} pas pu être copiée${missing > 1 ? 's' : ''}.` : ''}`
        await leave({ text, ...(publish && { slug: product.slug }) })
      } catch (error) {
        applyApiError(form, error)
      }
    })()

  const missingRate = pricing.cny_rate === null && (page.tiers ?? []).some(({ currency }) => currency === 'CNY')
  const busy = isSubmitting || reject.isPending

  const listed = [
    { label: 'Prix par quantité', count: typed.filter(({ unit_price }) => unit_price !== '').length },
    { label: 'Photos choisies', count: photos.length },
    { label: 'Variantes', count: variants.fields.length },
    { label: 'Caractéristiques', count: attributes.fields.length },
  ]
  const aside = (
    <Panel title="Actions">
      <div className="flex flex-col gap-gutter-sm">
        {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
        {Object.keys(errors).some((name) => name !== 'root') && <FormAlert>Corrigez les champs signalés en rouge.</FormAlert>}
        {reject.error && <FormAlert>{toApiError(reject.error).message}</FormAlert>}
        {canPublish && <Button className="min-h-11" disabled={busy} onClick={() => void save(true)}>Ajouter et publier</Button>}
        <Button type="submit" variant="secondary" className="min-h-11" disabled={busy}>Ajouter en brouillon</Button>
        {isSubmitting && <span role="status">Copie des photos…</span>}
        {rejecting ? (
          <>
            <p>Rejeter ce produit ?</p>
            <Button variant="danger" className="min-h-11" disabled={busy} onClick={() => reject.mutate()}>Oui, rejeter</Button>
            <Button variant="outline" className="min-h-11" disabled={busy} onClick={() => setRejecting(false)}>Non</Button>
          </>
        ) : (
          <Button variant="outline" className="min-h-11 text-error" disabled={busy} onClick={() => setRejecting(true)}>Rejeter</Button>
        )}
      </div>
    </Panel>
  )

  return (
    <form noValidate onSubmit={(event) => { event.preventDefault(); void save(false) }} className="flex flex-col gap-gutter-lg">
      <Columns summary={<Panel title="Résumé"><Facts rows={listed.map(({ label, count }) => [label, count])} /></Panel>} aside={aside}>
        <Block title="Fiche" help="Les textes viennent du fournisseur : traduisez-les pour vos clients.">
          <div className="grid gap-gutter-lg md:grid-cols-2">
            <div className="md:col-span-2">
              <TextField label="Nom du produit" error={errors.name?.message} {...form.register('name')} />
            </div>
            <SelectField label="Catégorie" {...form.register('category_id', { onChange: ({ target }: { target: { value: string } }) => applyCategory(target.value) })}>
              <option value="">À choisir</option>
              {categories.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
            </SelectField>
            <TextField label="Marque (facultatif)" error={errors.brand?.message} {...form.register('brand')} />
            <div className="md:col-span-2">
              <TextArea label="Résumé" rows={2} error={errors.short_description?.message} {...form.register('short_description')} />
            </div>
            <div className="md:col-span-2">
              <TextArea label="Description détaillée (facultatif)" error={errors.description?.message} {...form.register('description')} />
            </div>
          </div>
        </Block>

        <Block title="Prix de vente" help="Prix par pièce en USD, hors transport. Laissez une seule ligne sans prix pour afficher « Prix sur devis ».">
          {missingRate && (
            <p className="mb-gutter-lg rounded bg-gold-container p-gutter-md text-on-gold-container">
              Prix en yuans : enregistrez le taux du yuan dans <Link to="/admin/prix" className="font-semibold underline">Marge et taux</Link>, ou saisissez vos prix ici.
            </p>
          )}
          {(page.tiers ?? []).length > 0 && (
            <div className="mb-gutter-lg flex flex-wrap items-end gap-gutter-md">
              <div className="w-32">
                <TextField label="Marge (%)" inputMode="decimal" value={margin} onChange={({ target }) => setMargin(target.value)} />
              </div>
              <Button variant="outline" className="min-h-11" disabled={recalculate.isPending} onClick={() => recalculate.mutate(margin)}>Recalculer les prix</Button>
              {recalculate.error && <FormAlert>{Object.values(toApiError(recalculate.error).fields)[0] ?? toApiError(recalculate.error).message}</FormAlert>}
            </div>
          )}
          <ul className="flex flex-col gap-gutter-md">
            {tiers.fields.map(({ id }, index) => {
              const cost = costFor(pricing, typed[index]?.min_quantity ?? '')
              const entered = cleanNumber(typed[index]?.unit_price ?? '')
              const gain = cost !== null && /^\d+(\.\d{1,2})?$/.test(entered) ? toCents(entered) - toCents(cost) : null
              return (
                <li key={id} className="grid grid-cols-[1fr_1fr_auto] items-start gap-gutter-sm sm:grid-cols-[160px_160px_1fr_auto] sm:gap-gutter-md">
                  <TextField label={index === 0 ? 'Minimum de commande' : 'À partir de'} inputMode="numeric" error={errors.tiers?.[index]?.min_quantity?.message} {...form.register(`tiers.${index}.min_quantity`)} />
                  <TextField label="Votre prix (USD)" inputMode="decimal" error={errors.tiers?.[index]?.unit_price?.message} {...form.register(`tiers.${index}.unit_price`)} />
                  <p className="order-last col-span-3 text-body-sm text-light-on-surface-variant sm:order-none sm:col-span-1 sm:pt-7">
                    {cost !== null && <>Coût {formatUsd(toCents(cost))}</>}
                    {gain !== null && (gain < 0 ? <strong className="text-error"> · vente à perte</strong> : <> · gain {formatUsd(gain)}</>)}
                  </p>
                  <div className="pt-5">{index > 0 && <RemoveButton label={`Retirer la ligne ${index + 1}`} onClick={() => tiers.remove(index)} />}</div>
                </li>
              )
            })}
          </ul>
          <Button variant="outline" className="mt-gutter-lg min-h-11" onClick={() => tiers.append({ min_quantity: '', unit_price: '' })}>
            <Plus className="size-4" aria-hidden="true" />
            Ajouter un prix par quantité
          </Button>
        </Block>

        <Block title="Photos">
          <PhotoPicker photos={allPhotos} selected={photos.slice(0, MAX_PHOTOS)} onChange={setPhotos} />
        </Block>

        <Block title="Variantes" help="Elles ont toutes les mêmes prix. Sans variante, le produit a un modèle unique. Une variante garde sa photo si celle-ci est choisie plus haut.">
          <ul className="grid gap-gutter-sm sm:grid-cols-2 lg:grid-cols-3">
            {variants.fields.map(({ id, image_url }, index) => (
              <li key={id} className="flex items-end gap-gutter-xs">
                {photos.includes(image_url) && <img src={image_url} alt="" loading="lazy" referrerPolicy="no-referrer" className="size-11 shrink-0 rounded border border-border-subtle object-cover" />}
                <div className="min-w-0 flex-1">
                  <TextField label={`Variante ${index + 1}`} error={errors.variants?.[index]?.name?.message} {...form.register(`variants.${index}.name`)} />
                </div>
                <RemoveButton label={`Retirer la variante ${index + 1}`} onClick={() => variants.remove(index)} />
              </li>
            ))}
          </ul>
          <div className="mt-gutter-lg flex flex-wrap items-end gap-gutter-lg">
            <Button variant="outline" className="min-h-11" onClick={() => variants.append({ name: '', image_url: '' })}>
              <Plus className="size-4" aria-hidden="true" />
              Ajouter une variante
            </Button>
            <div className="w-44">
              <TextField label="Poids par pièce (kg)" inputMode="decimal" error={errors.weight_kg?.message} {...form.register('weight_kg')} />
            </div>
          </div>
        </Block>

        <Block title="Caractéristiques" help="Gardez seulement celles qui aident vos clients à choisir.">
          <ul className="flex flex-col gap-gutter-sm">
            {attributes.fields.map(({ id }, index) => (
              <li key={id} className="grid grid-cols-[1fr_1fr_auto] items-end gap-gutter-sm">
                <TextField label="Nom" error={errors.attributes?.[index]?.name?.message} {...form.register(`attributes.${index}.name`)} />
                <TextField label="Valeur" error={errors.attributes?.[index]?.value?.message} {...form.register(`attributes.${index}.value`)} />
                <RemoveButton label={`Retirer la caractéristique ${index + 1}`} onClick={() => attributes.remove(index)} />
              </li>
            ))}
          </ul>
          <Button variant="outline" className="mt-gutter-lg min-h-11" onClick={() => attributes.append({ name: '', value: '' })}>
            <Plus className="size-4" aria-hidden="true" />
            Ajouter une caractéristique
          </Button>
        </Block>

      </Columns>
    </form>
  )
}
