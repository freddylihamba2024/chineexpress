import { zodResolver } from '@hookform/resolvers/zod'
import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { TextField } from '@/components/forms/TextField'
import { updateIdentity } from '../api/profile'
import { sessionKey } from '../hooks/useSession'
import { identitySchema } from '../schemas'
import type { CurrentUser } from '../types'
import { ProfileCard } from './ProfileCard'

export function IdentityForm({ user }: { user: CurrentUser }) {
  const client = useQueryClient()
  const form = useForm({
    resolver: zodResolver(identitySchema),
    defaultValues: { first_name: user.first_name, last_name: user.last_name, email: user.email ?? '' },
  })
  const { errors, isSubmitting, isDirty } = form.formState
  const [saved, setSaved] = useState(false)

  const submit = form.handleSubmit(async (values) => {
    setSaved(false)
    try {
      const result = await updateIdentity(values)
      client.setQueryData(sessionKey, result)
      form.reset({ first_name: result.first_name, last_name: result.last_name, email: result.email ?? '' })
      setSaved(true)
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <ProfileCard
      title="Mes informations"
      submitLabel="Enregistrer"
      onSubmit={submit}
      isSubmitting={isSubmitting}
      error={errors.root?.message}
      success={saved && !isDirty ? 'Informations enregistrées.' : undefined}
    >
      <div className="grid gap-gutter-md md:grid-cols-3">
        <TextField label="Prénom" autoComplete="given-name" error={errors.first_name?.message} {...form.register('first_name')} />
        <TextField label="Nom" autoComplete="family-name" error={errors.last_name?.message} {...form.register('last_name')} />
        <TextField
          label="E-mail (facultatif)"
          type="email"
          autoComplete="email"
          hint="Conseillé : il permet de retrouver l’accès à votre compte."
          error={errors.email?.message}
          {...form.register('email')}
        />
      </div>
    </ProfileCard>
  )
}
