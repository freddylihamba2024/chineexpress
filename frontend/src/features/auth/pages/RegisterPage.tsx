import { zodResolver } from '@hookform/resolvers/zod'
import { useForm, useWatch } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Button } from '@/components/ui/Button'
import type { RegisterInput } from '../api/auth'
import { AuthTabs } from '../components/AuthTabs'
import { useRegister } from '../hooks/useSession'
import { registerSchema } from '../schemas'

const accountTypes = [
  { value: 'individual', label: 'Particulier' },
  { value: 'business', label: 'Grossiste ou entreprise' },
]

export function RegisterPage() {
  const { mutateAsync: createAccount } = useRegister()
  const form = useForm({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      account_type: 'individual' as RegisterInput['account_type'],
      first_name: '',
      last_name: '',
      company_name: '',
      phone: '',
      email: '',
      password: '',
    },
  })
  const { errors, isSubmitting } = form.formState
  const isBusiness = useWatch({ control: form.control, name: 'account_type' }) === 'business'

  const submit = form.handleSubmit(({ company_name, ...values }) =>
    createAccount(values.account_type === 'business' ? { ...values, company_name } : values).catch((error: unknown) =>
      applyApiError(form, error),
    ),
  )

  return (
    <>
      <h1 className="sr-only">Créer un compte</h1>
      <AuthTabs />
      <form onSubmit={(event) => void submit(event)} noValidate className="flex flex-col gap-gutter-lg">
        {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
        <fieldset>
          <legend className="mb-gutter-xs font-label text-label-md text-dark-text">Type de compte</legend>
          <div className="grid grid-cols-2 gap-gutter-sm">
            {accountTypes.map(({ value, label }) => (
              <label
                key={value}
                className="flex min-h-11 cursor-pointer items-center gap-gutter-sm rounded border border-border-subtle p-gutter-sm font-label text-label-md text-dark-text has-checked:border-primary-navy has-checked:bg-primary-navy-container"
              >
                <input type="radio" value={value} className="accent-primary-navy" {...form.register('account_type')} />
                {label}
              </label>
            ))}
          </div>
        </fieldset>
        {isBusiness && (
          <TextField
            label="Nom de l’entreprise"
            autoComplete="organization"
            error={errors.company_name?.message}
            {...form.register('company_name')}
          />
        )}
        <div className="grid gap-gutter-lg sm:grid-cols-2">
          <TextField label="Prénom" autoComplete="given-name" error={errors.first_name?.message} {...form.register('first_name')} />
          <TextField label="Nom" autoComplete="family-name" error={errors.last_name?.message} {...form.register('last_name')} />
        </div>
        <TextField
          label="Numéro WhatsApp"
          type="tel"
          placeholder="Ex. : +243 81 234 5678"
          autoComplete="tel"
          error={errors.phone?.message}
          {...form.register('phone')}
        />
        <TextField
          label="E-mail (facultatif)"
          type="email"
          autoComplete="email"
          hint="Conseillé : il permet de retrouver l’accès à votre compte."
          error={errors.email?.message}
          {...form.register('email')}
        />
        <TextField
          label="Mot de passe"
          type="password"
          autoComplete="new-password"
          hint="Au moins 8 caractères."
          error={errors.password?.message}
          {...form.register('password')}
        />
        {/* Nouvel onglet : la saisie en cours n'est pas perdue. */}
        <p className="text-body-sm text-light-on-surface-variant">
          En créant un compte, vous acceptez nos{' '}
          <a href="/conditions" target="_blank" rel="noreferrer" className="text-primary-navy underline">conditions d’utilisation</a> et notre{' '}
          <a href="/confidentialite" target="_blank" rel="noreferrer" className="text-primary-navy underline">politique de confidentialité</a>.
        </p>
        <Button type="submit" variant="secondary" disabled={isSubmitting} className="min-h-11 w-full">
          {isSubmitting ? 'Création…' : 'Créer mon compte'}
        </Button>
      </form>
    </>
  )
}
