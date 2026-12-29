import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { addAddress, updateAddress } from '@/services/addresses'
import { listCities, listProvinces } from '@/services/reference'
import type { Address } from '@/types/address'

const schema = z.object({
  recipient_name: z.string().trim().min(1, 'Indiquez le nom du destinataire.').max(160, 'Nom trop long.'),
  recipient_phone: z.string().trim().min(1, 'Indiquez un numéro.').max(30, 'Numéro trop long.'),
  address_line1: z.string().trim().min(1, 'Indiquez l’adresse.').max(255, 'Adresse trop longue.'),
  landmark: z.string().trim().max(255, 'Texte trop long.'),
  province_id: z.string().min(1),
  city_id: z.string(),
  is_default: z.boolean(),
})

interface AddressFormProps {
  /** Adresse à modifier ; absente pour un ajout. */
  address?: Address
  onSaved: (id: number) => void
  onCancel?: (() => void) | undefined
}

export function AddressForm({ address, onSaved, onCancel }: AddressFormProps) {
  const client = useQueryClient()
  const form = useForm({
    resolver: zodResolver(schema),
    defaultValues: {
      recipient_name: address?.recipient_name ?? '',
      recipient_phone: address?.recipient_phone ?? '',
      address_line1: address?.address_line1 ?? '',
      landmark: address?.landmark ?? '',
      province_id: String(address?.province_id ?? ''),
      city_id: String(address?.city_id ?? ''),
      is_default: address?.is_default ?? false,
    },
  })
  const { errors, isSubmitting } = form.formState
  const [province, city] = useWatch({ control: form.control, name: ['province_id', 'city_id'] })
  const { data: provinces = [] } = useQuery({ queryKey: ['reference', 'provinces'], queryFn: listProvinces, staleTime: Infinity })
  const { data: cities = [] } = useQuery({
    queryKey: ['reference', 'cities', province],
    queryFn: () => listCities(Number(province)),
    enabled: province !== '',
    staleTime: Infinity,
  })

  const submit = form.handleSubmit(async ({ province_id, city_id, landmark, ...values }) => {
    const input = {
      // L'API remplace l'adresse entière : garder ce que ce formulaire n'affiche pas.
      ...(address && {
        label: address.label,
        address_line2: address.address_line2,
        postal_code: address.postal_code,
        country_id: address.country_id,
        address_type: address.address_type,
      }),
      ...values,
      province_id: Number(province_id),
      ...(landmark && { landmark }),
      ...(city_id && { city_id: Number(city_id) }),
    }

    try {
      const saved = await (address ? updateAddress(address.id, input) : addAddress(input))
      await client.invalidateQueries({ queryKey: ['me', 'addresses'] })
      onSaved(saved.id)
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <form noValidate onSubmit={(event) => void submit(event)} className="flex flex-col gap-gutter-lg rounded bg-soft-gray p-gutter-lg">
      <h3 className="font-title text-title-md text-primary-navy">{address ? 'Modifier l’adresse' : 'Nouvelle adresse'}</h3>
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <TextField label="Destinataire" autoComplete="name" error={errors.recipient_name?.message} {...form.register('recipient_name')} />
      <TextField label="Téléphone" type="tel" autoComplete="tel" error={errors.recipient_phone?.message} {...form.register('recipient_phone')} />
      <div>
        {/* Valeur contrôlée : les options arrivent après l'affichage du formulaire. */}
        <SelectField label="Province" {...form.register('province_id', { onChange: () => form.setValue('city_id', '') })} value={province}>
          <option value="">Choisir</option>
          {provinces.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
        </SelectField>
        {errors.province_id && <p role="alert" className="mt-gutter-xs text-body-sm text-error">Choisissez une province.</p>}
      </div>
      {cities.length > 0 && (
        <SelectField label="Ville (facultatif)" {...form.register('city_id')} value={city}>
          <option value="">Choisir</option>
          {cities.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
        </SelectField>
      )}
      <TextField label="Adresse" placeholder="Numéro, avenue, quartier, commune" error={errors.address_line1?.message} {...form.register('address_line1')} />
      <TextField label="Point de repère (facultatif)" error={errors.landmark?.message} {...form.register('landmark')} />
      <label className="flex min-h-11 cursor-pointer items-center gap-gutter-sm">
        <input type="checkbox" className="size-5 accent-primary-navy" {...form.register('is_default')} />
        Adresse par défaut
      </label>
      <div className="flex flex-wrap gap-gutter-md">
        <Button type="submit" variant="secondary" className="min-h-11" disabled={isSubmitting}>Enregistrer l’adresse</Button>
        {onCancel && <Button variant="outline" className="min-h-11" onClick={onCancel}>Retour</Button>}
      </div>
    </form>
  )
}
