import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Link, useLocation } from 'react-router'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import { AuthTabs } from '../components/AuthTabs'
import { useLogin } from '../hooks/useSession'
import { loginSchema } from '../schemas'

export function LoginPage() {
  const { state } = useLocation() as { state: { passwordChanged?: boolean } | null }
  const { mutateAsync: login } = useLogin()
  const form = useForm({ resolver: zodResolver(loginSchema), defaultValues: { identifier: '', password: '' } })
  const { errors, isSubmitting } = form.formState

  // La redirection est faite par GuestOnly dès que la session est ouverte.
  const submit = form.handleSubmit((values) => login(values).catch((error: unknown) => applyApiError(form, error)))

  return (
    <>
      <h1 className="sr-only">Connexion</h1>
      <AuthTabs />
      <form onSubmit={(event) => void submit(event)} noValidate className="flex flex-col gap-gutter-lg">
        {state?.passwordChanged && (
          <p role="status" className="rounded bg-success-container p-gutter-md text-body-md text-on-success-container">
            Mot de passe enregistré. Vous pouvez vous connecter.
          </p>
        )}
        {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
        <TextField
          label="E-mail ou numéro WhatsApp"
          placeholder="Ex. : +243 81 234 5678"
          autoComplete="username"
          autoCapitalize="none"
          error={errors.identifier?.message}
          {...form.register('identifier')}
        />
        <TextField
          label="Mot de passe"
          type="password"
          autoComplete="current-password"
          error={errors.password?.message}
          aside={
            <Link to="/mot-de-passe-oublie" className="font-label text-label-sm text-express-orange-text hover:underline">
              Mot de passe oublié ?
            </Link>
          }
          {...form.register('password')}
        />
        <Button type="submit" disabled={isSubmitting} className="min-h-11 w-full">
          {isSubmitting ? 'Connexion…' : 'Se connecter'}
        </Button>
      </form>
    </>
  )
}
