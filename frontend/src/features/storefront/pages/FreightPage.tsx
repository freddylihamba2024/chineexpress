import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { toCents } from '@/utils/money'
import { estimateFreight } from '../api/storefront'
import { LoadError, Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { Price } from '../components/Price'
import { useFreightRates } from '../hooks/queries'
import type { FreightOption, FreightRate } from '../types'

const modes = { air: 'Aérien', sea: 'Maritime', road: 'Routier', multimodal: 'Multimodal' } as const

const unique = (values: string[]) => [...new Set(values)]

function Options({ options }: { options: FreightOption[] }) {
  if (options.length === 0) {
    return <p>Aucun tarif ne correspond. Essayez une autre catégorie, ou indiquez aussi le volume.</p>
  }

  return (
    <ul className="flex flex-col gap-gutter-md">
      {options.map(({ transport_mode, price, days_min, days_max }, index) => (
        <li key={index} className="flex items-center justify-between gap-gutter-lg rounded border border-border-subtle p-gutter-lg">
          <span>
            <span className="block font-title text-title-md text-primary-navy">{modes[transport_mode]}</span>
            <span className="text-light-on-surface-variant">{days_min === days_max ? days_min : `${days_min} à ${days_max}`} jours</span>
          </span>
          <Price cents={toCents(price)} className="font-title text-title-lg text-primary-navy" />
        </li>
      ))}
    </ul>
  )
}

function Calculator({ rates }: { rates: FreightRate[] }) {
  const destinations = unique(rates.map(({ destination }) => destination))
  const [destination, setDestination] = useState(destinations[0]!)
  const categories = unique(rates.filter((rate) => rate.destination === destination).map(({ goods_category }) => goods_category))
  const units = new Set(rates.filter((rate) => rate.destination === destination).map(({ unit }) => unit))
  const estimate = useMutation({ mutationFn: estimateFreight })
  const error = estimate.error && toApiError(estimate.error)

  return (
    <div className="grid items-start gap-gutter-xl lg:grid-cols-2">
      <Card className="p-gutter-xl">
        <form
          noValidate
          onChange={() => estimate.reset()}
          onSubmit={(event) => {
            event.preventDefault()
            const data = new FormData(event.currentTarget)
            const read = (name: string) => String(data.get(name) ?? '').trim().replace(',', '.')
            estimate.mutate({ destination, goods_category: read('goods_category'), weight_kg: read('weight_kg'), volume_m3: read('volume_m3') })
          }}
          className="flex flex-col gap-gutter-lg"
        >
          {error && Object.keys(error.fields).length === 0 && <FormAlert>{error.message}</FormAlert>}
          <SelectField label="Destination" value={destination} onChange={(event) => setDestination(event.target.value)}>
            {destinations.map((name) => <option key={name}>{name}</option>)}
          </SelectField>
          <SelectField key={destination} label="Type de marchandise" name="goods_category">
            {categories.map((name) => <option key={name}>{name}</option>)}
          </SelectField>
          {units.has('kg') && <TextField label="Poids en kg" name="weight_kg" inputMode="decimal" error={error?.fields.weight_kg} />}
          {units.has('m3') && (
            <TextField
              label="Volume en m³"
              name="volume_m3"
              inputMode="decimal"
              hint="Longueur × largeur × hauteur, en mètres"
              error={error?.fields.volume_m3 ?? (units.has('kg') ? undefined : error?.fields.weight_kg)}
            />
          )}
          <Button type="submit" className="min-h-12" disabled={estimate.isPending}>{estimate.isPending ? 'Calcul…' : 'Estimer'}</Button>
        </form>
      </Card>
      <Card className="flex flex-col gap-gutter-lg p-gutter-xl">
        <h2 className="font-headline text-headline-sm text-primary-navy">Estimation indicative</h2>
        <div role="status">
          {estimate.data ? <Options options={estimate.data} /> : <p className="text-light-on-surface-variant">Remplissez le formulaire pour voir les options.</p>}
        </div>
        <p className="text-body-sm text-light-on-surface-variant">
          Le montant définitif est fixé après la pesée ou la mesure de votre marchandise. Il est payé séparément du devis.
        </p>
      </Card>
    </div>
  )
}

export function FreightPage() {
  usePageMeta({
    title: 'Calculateur de fret Chine vers RDC',
    description: 'Estimez le prix et la durée du transport de vos marchandises de la Chine vers la RDC.',
  })
  const { data: rates, error, refetch } = useFreightRates()

  return (
    <PageContainer className="py-gutter-xl md:py-gutter-2xl">
      <h1 className="font-headline text-headline-md text-primary-navy md:text-headline-lg">Estimez votre transport Chine → RDC</h1>
      <p className="mt-gutter-xs mb-gutter-xl text-light-on-surface-variant">Le transport est toujours séparé du prix de la marchandise.</p>
      {rates ? (
        rates.length > 0 ? (
          <Calculator rates={rates} />
        ) : (
          <Notice title="Les tarifs seront bientôt publiés">
            <p className="text-light-on-surface-variant">En attendant, demandez un devis : le transport y sera estimé.</p>
            <Link to="/catalogue" className={buttonClass('secondary')}>Voir le catalogue</Link>
          </Notice>
        )
      ) : error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : (
        <p role="status">Chargement…</p>
      )}
    </PageContainer>
  )
}
