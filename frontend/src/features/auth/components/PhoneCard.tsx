import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'
import { cn } from '@/utils/cn'
import { sendPhoneCode, verifyPhone } from '../api/profile'
import { sessionKey } from '../hooks/useSession'
import { phoneCodeSchema } from '../schemas'
import type { CurrentUser } from '../types'

export function PhoneCard({ user, help = 'Pour changer de numéro, écrivez à notre équipe.', narrow = false }: { user: CurrentUser; help?: string; narrow?: boolean }) {
  const client = useQueryClient()
  const send = useMutation({ mutationFn: sendPhoneCode })
  const form = useForm({ resolver: zodResolver(phoneCodeSchema), defaultValues: { code: '' } })
  const { errors, isSubmitting } = form.formState

  const submit = form.handleSubmit(async ({ code }) => {
    try {
      client.setQueryData(sessionKey, await verifyPhone(code))
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <Card className="flex flex-col gap-gutter-md sm:p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
        <h2 className="font-title text-title-lg text-primary-navy">Téléphone</h2>
        <Badge tone={user.phone_verified ? 'success' : 'warning'}>{user.phone_verified ? 'Vérifié' : 'Non vérifié'}</Badge>
      </div>
      {send.error && <FormAlert>{toApiError(send.error).message}</FormAlert>}
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <div className={cn('grid items-end gap-gutter-md', !narrow && 'md:grid-cols-3')}>
        <div>
          <p className="font-label text-label-md text-dark-text">Numéro</p>
          <p className="flex min-h-11 items-center tabular-nums">{user.phone}</p>
        </div>
        {!user.phone_verified && (
          <Button variant={send.isSuccess ? 'outline' : 'primary'} className="min-h-11" disabled={send.isPending} onClick={() => send.mutate()}>
            {send.isSuccess ? 'Renvoyer le code' : 'Recevoir un code sur WhatsApp'}
          </Button>
        )}
      </div>
      {!user.phone_verified && send.isSuccess && (
        <form noValidate onSubmit={(event) => void submit(event)} className={cn('grid items-start gap-gutter-md', !narrow && 'md:grid-cols-3')}>
          <TextField
            label="Code à 6 chiffres"
            inputMode="numeric"
            autoComplete="one-time-code"
            maxLength={6}
            error={errors.code?.message}
            {...form.register('code')}
          />
          <Button type="submit" variant="secondary" className={cn('min-h-11', !narrow && 'md:mt-gutter-xl md:justify-self-start')} disabled={isSubmitting}>Vérifier</Button>
        </form>
      )}
      <p className="text-body-sm text-light-on-surface-variant">{help}</p>
    </Card>
  )
}
