import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { AddressForm } from '@/components/shared/AddressForm'
import { LoadError } from '@/components/shared/Notice'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { listAddresses, removeAddress } from '@/services/addresses'
import { toApiError } from '@/services/apiError'

export function AddressBook() {
  const client = useQueryClient()
  const { data: addresses, error, refetch } = useQuery({ queryKey: ['me', 'addresses'], queryFn: listAddresses })
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const [removing, setRemoving] = useState<number | null>(null)
  const remove = useMutation({
    mutationFn: removeAddress,
    onSuccess: () => setRemoving(null),
    onSettled: () => client.invalidateQueries({ queryKey: ['me', 'addresses'] }),
  })
  const close = () => setEditing(null)

  if (error) return <LoadError error={error} onRetry={refetch} />

  return (
    <Card className="flex flex-col gap-gutter-md sm:p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
        <h2 className="font-title text-title-lg text-primary-navy">Mes adresses de livraison</h2>
        {editing !== 'new' && <Button variant="secondary" className="min-h-11" onClick={() => setEditing('new')}>Ajouter une adresse</Button>}
      </div>
      {editing === 'new' && <AddressForm onSaved={close} onCancel={close} />}
      {remove.error && <FormAlert>{toApiError(remove.error).message}</FormAlert>}
      {!addresses && <p role="status">Chargement…</p>}
      {addresses?.length === 0 && editing !== 'new' && <p className="text-light-on-surface-variant">Aucune adresse enregistrée.</p>}
      <ul className="flex flex-col gap-gutter-md">
        {addresses?.map((address) => (
          <li key={address.id}>
            {editing === address.id ? (
              <AddressForm address={address} onSaved={close} onCancel={close} />
            ) : (
              <div className="flex flex-wrap items-center justify-between gap-gutter-md rounded border border-border-subtle p-gutter-md">
                <div className="min-w-0">
                  <p className="flex flex-wrap items-center gap-gutter-sm font-title text-title-md break-words">
                    {address.recipient_name}, {address.recipient_phone}
                    {address.is_default && <Badge tone="success">Par défaut</Badge>}
                  </p>
                  <p className="break-words text-light-on-surface-variant">
                    {[address.address_line1, address.address_line2, address.landmark, address.city, address.province].filter(Boolean).join(', ')}
                  </p>
                </div>
                <div className="flex flex-wrap items-center gap-gutter-sm">
                  {removing === address.id ? (
                    <>
                      <span>Retirer cette adresse ?</span>
                      <Button variant="secondary" className="min-h-11" disabled={remove.isPending} onClick={() => remove.mutate(address.id)}>Oui, retirer</Button>
                      <Button variant="outline" className="min-h-11" disabled={remove.isPending} onClick={() => setRemoving(null)}>Non, garder</Button>
                    </>
                  ) : (
                    <>
                      <Button variant="outline" className="min-h-11" onClick={() => setEditing(address.id)}>Modifier</Button>
                      <Button variant="outline" className="min-h-11 text-error" onClick={() => setRemoving(address.id)}>Retirer</Button>
                    </>
                  )}
                </div>
              </div>
            )}
          </li>
        ))}
      </ul>
    </Card>
  )
}
