import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { requestPasswordCode, resetPassword } from '../api/auth'
import { forgotSchema, resetSchema } from '../schemas'

function RequestCodeForm({ onSent }: { onSent: (identifier: string) => void }) {
  const form = useForm({ resolver: zodResolver(forgotSchema), defaultValues: { identifier: '' } })
  const { errors, isSubmitting } = form.formState

  const submit = form.handleSubmit(({ identifier }) =>
    requestPasswordCode(identifier).then(
      () => onSent(identifier),
      (error: unknown) => applyApiError(form, error),
    ),
  )

  return (
    <form onSubmit={(event) => void submit(event)} noValidate className="flex flex-col gap-gutter-lg">
      <div className="flex flex-col items-start gap-gutter-sm">
        <Badge>Étape 1</Badge>
        <h2 className="font-title text-title-lg text-primary-navy">Recevoir votre code</h2>
      </div>
      <p className="text-body-md text-secondary-text">Nous envoyons un code à l’adresse e-mail de votre compte.</p>
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <TextField
        label="E-mail ou numéro WhatsApp"
        autoComplete="username"
        autoCapitalize="none"
        error={errors.identifier?.message}
        {...form.register('identifier')}
      />
      <Button type="submit" disabled={isSubmitting} className="min-h-11 w-full">
        {isSubmitting ? 'Envoi…' : 'Recevoir un code'}
      </Button>
    </form>
  )
}

function ResetForm({ identifier, onRestart }: { identifier: string; onRestart: () => void }) {
  const navigate = useNavigate()
  const form = useForm({ resolver: zodResolver(resetSchema), defaultValues: { code: '', password: '' } })
  const { errors, isSubmitting } = form.formState

  const submit = form.handleSubmit((values) =>
    resetPassword({ identifier, ...values }).then(
      () => navigate('/connexion', { replace: true, state: { passwordChanged: true } }),
      (error: unknown) => applyApiError(form, error),
    ),
  )

  return (
    <form onSubmit={(event) => void submit(event)} noValidate className="flex flex-col gap-gutter-lg">
      <div className="flex flex-col items-start gap-gutter-sm">
        <Badge>Étape 2</Badge>
        <h2 className="font-title text-title-lg text-primary-navy">Définir le nouveau mot de passe</h2>
      </div>
      <p role="status" className="text-body-md text-secondary-text">
        Si un compte avec e-mail correspond à « {identifier} », un code vient de lui être envoyé. Il est valable 15 minutes.
      </p>
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <TextField
        label="Code reçu"
        inputMode="numeric"
        autoComplete="one-time-code"
        maxLength={6}
        className="tabular-nums"
        error={errors.code?.message}
        {...form.register('code')}
      />
      <TextField
        label="Nouveau mot de passe"
        type="password"
        autoComplete="new-password"
        hint="Au moins 8 caractères."
        error={errors.password?.message}
        {...form.register('password')}
      />
      <div className="flex flex-col gap-gutter-md sm:flex-row">
        <Button type="submit" disabled={isSubmitting} className="min-h-11 flex-1">
          {isSubmitting ? 'Enregistrement…' : 'Enregistrer le mot de passe'}
        </Button>
        <Button variant="outline" onClick={onRestart} className="min-h-11">
          Demander un autre code
        </Button>
      </div>
    </form>
  )
}

export function ForgotPasswordPage() {
  const [identifier, setIdentifier] = useState<string | null>(null)

  return (
    <>
      <h1 className="mb-gutter-xl text-center font-headline text-headline-sm text-primary-navy">Choisir un mot de passe</h1>
      {identifier === null ? (
        <RequestCodeForm onSent={setIdentifier} />
      ) : (
        <ResetForm identifier={identifier} onRestart={() => setIdentifier(null)} />
      )}
      <Link to="/connexion" className="mt-gutter-lg flex min-h-11 items-center justify-center font-label text-label-lg text-express-orange-text hover:underline">
        Retour à la connexion
      </Link>
    </>
  )
}
