import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { Link, Navigate, useLocation } from 'react-router'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { sendEmailCode, verifyEmail } from '../api/profile'
import { homeOf } from '../home'
import { sessionKey, useSession } from '../hooks/useSession'
import { contactCodeSchema } from '../schemas'

/** Juste après l'inscription : le code vient d'être envoyé, et cette étape peut être remise à plus tard. */
export function VerifyEmailPage() {
  usePageMeta({ title: 'Confirmer mon e-mail', noindex: true })
  const { state } = useLocation() as { state: { from?: string } | null }
  const { data: user } = useSession()
  const client = useQueryClient()
  const resend = useMutation({ mutationFn: sendEmailCode })
  const form = useForm({ resolver: zodResolver(contactCodeSchema), defaultValues: { code: '' } })
  const { errors, isSubmitting } = form.formState

  if (!user) return null

  const next = state?.from ?? homeOf(user)
  if (!user.email || user.email_verified) return <Navigate to={next} replace />

  const submit = form.handleSubmit(async ({ code }) => {
    try {
      client.setQueryData(sessionKey, await verifyEmail(code))
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <form noValidate onSubmit={(event) => void submit(event)} className="flex flex-col gap-gutter-lg">
      <div>
        <h1 className="font-headline text-headline-md text-primary-navy">Confirmez votre e-mail</h1>
        <p className="mt-gutter-sm text-light-on-surface-variant">
          Votre compte est créé. Saisissez le code envoyé à <strong className="break-all text-dark-text">{user.email}</strong>. Regardez aussi dans vos courriers indésirables.
        </p>
      </div>
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      {resend.error && <FormAlert>{toApiError(resend.error).message}</FormAlert>}
      {resend.isSuccess && <p role="status">Un nouveau code est envoyé. Le précédent n’est plus valable.</p>}
      <TextField
        label="Code à 6 chiffres"
        inputMode="numeric"
        autoComplete="one-time-code"
        maxLength={6}
        error={errors.code?.message}
        {...form.register('code')}
      />
      <Button type="submit" variant="secondary" className="min-h-11 w-full" disabled={isSubmitting}>Vérifier</Button>
      <Button variant="outline" className="min-h-11 w-full" disabled={resend.isPending} onClick={() => resend.mutate()}>Renvoyer le code</Button>
      <Link to={next} replace className="text-center font-label text-label-lg text-express-orange-text hover:underline">Plus tard</Link>
    </form>
  )
}
