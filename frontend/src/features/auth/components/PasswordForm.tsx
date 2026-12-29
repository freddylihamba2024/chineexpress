import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { TextField } from '@/components/forms/TextField'
import { changePassword } from '../api/profile'
import { changePasswordSchema } from '../schemas'
import { ProfileCard } from './ProfileCard'

export function PasswordForm() {
  const form = useForm({ resolver: zodResolver(changePasswordSchema), defaultValues: { current_password: '', password: '' } })
  const { errors, isSubmitting, isDirty } = form.formState
  const [saved, setSaved] = useState(false)

  const submit = form.handleSubmit(async (values) => {
    setSaved(false)
    try {
      await changePassword(values)
      form.reset()
      setSaved(true)
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <ProfileCard
      title="Mot de passe"
      submitLabel="Mettre à jour le mot de passe"
      onSubmit={submit}
      isSubmitting={isSubmitting}
      error={errors.root?.message}
      success={saved && !isDirty ? 'Mot de passe modifié. Vos autres appareils sont déconnectés.' : undefined}
    >
      <div className="grid gap-gutter-md md:grid-cols-2">
        <TextField label="Mot de passe actuel" type="password" autoComplete="current-password" error={errors.current_password?.message} {...form.register('current_password')} />
        <TextField label="Nouveau mot de passe" type="password" autoComplete="new-password" hint="Au moins 8 caractères." error={errors.password?.message} {...form.register('password')} />
      </div>
    </ProfileCard>
  )
}
