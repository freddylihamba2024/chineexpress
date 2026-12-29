import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { AddressForm } from '@/components/shared/AddressForm'
import { Button } from '@/components/ui/Button'
import { listAddresses } from '@/services/addresses'
import { toApiError } from '@/services/apiError'

interface AddressPickerProps {
  value: number | null
  onChange: (id: number) => void
}

/** Adresses du client, ou formulaire s'il n'en a pas encore. */
export function AddressPicker({ value, onChange }: AddressPickerProps) {
  const { data: addresses, error } = useQuery({ queryKey: ['me', 'addresses'], queryFn: listAddresses })
  const [adding, setAdding] = useState(false)

  if (error) return <FormAlert>{toApiError(error).message}</FormAlert>
  if (!addresses) return <p role="status">Chargement des adresses…</p>

  if (adding || addresses.length === 0) {
    return (
      <AddressForm
        onSaved={(id) => {
          onChange(id)
          setAdding(false)
        }}
        onCancel={addresses.length > 0 ? () => setAdding(false) : undefined}
      />
    )
  }

  return (
    <fieldset>
      <legend className="mb-gutter-sm font-label text-label-lg">Adresse de livraison</legend>
      <div className="flex flex-col gap-gutter-sm">
        {addresses.map((address) => (
          <label key={address.id} className="flex cursor-pointer gap-gutter-md rounded border border-border-subtle p-gutter-md has-checked:border-primary-navy has-checked:bg-primary-navy-container">
            <input type="radio" name="address" checked={value === address.id} onChange={() => onChange(address.id)} className="mt-0.5 size-5 shrink-0 accent-primary-navy" />
            <span className="min-w-0 break-words">
              <span className="block font-semibold">{address.recipient_name}, {address.recipient_phone}</span>
              {[address.address_line1, address.landmark, address.city, address.province].filter(Boolean).join(', ')}
            </span>
          </label>
        ))}
      </div>
      <Button variant="outline" className="mt-gutter-md min-h-11" onClick={() => setAdding(true)}>Autre adresse</Button>
    </fieldset>
  )
}
