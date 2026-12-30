import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useForm } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { FormAlert } from '@/components/forms/FormAlert'
import { TextField } from '@/components/forms/TextField'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'
import { cn } from '@/utils/cn'
import { sessionKey } from '../hooks/useSession'
import { contactCodeSchema } from '../schemas'
import type { CurrentUser } from '../types'

interface Props {
  title: string
  label: string
  value: string
  verified: boolean
  sendLabel: string
  onSend: () => Promise<void>
  onVerify: (code: string) => Promise<CurrentUser>
  help: ReactNode
  narrow?: boolean
}

/** Téléphone ou e-mail : recevoir un code, puis le saisir. */
export function ContactCodeCard({ title, label, value, verified, sendLabel, onSend, onVerify, help, narrow = false }: Props) {
  const client = useQueryClient()
  const send = useMutation({ mutationFn: onSend })
  const form = useForm({ resolver: zodResolver(contactCodeSchema), defaultValues: { code: '' } })
  const { errors, isSubmitting } = form.formState

  const submit = form.handleSubmit(async ({ code }) => {
    try {
      client.setQueryData(sessionKey, await onVerify(code))
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <Card className="flex flex-col gap-gutter-md sm:p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
        <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
        <Badge tone={verified ? 'success' : 'warning'}>{verified ? 'Vérifié' : 'Non vérifié'}</Badge>
      </div>
      {send.error && <FormAlert>{toApiError(send.error).message}</FormAlert>}
      {errors.root && <FormAlert>{errors.root.message}</FormAlert>}
      <div className={cn('grid items-end gap-gutter-md', !narrow && 'md:grid-cols-3')}>
        <div className="min-w-0">
          <p className="font-label text-label-md text-dark-text">{label}</p>
          <p className="flex min-h-11 items-center break-all tabular-nums">{value}</p>
        </div>
        {!verified && (
          <Button variant={send.isSuccess ? 'outline' : 'primary'} className="min-h-11" disabled={send.isPending} onClick={() => send.mutate()}>
            {send.isSuccess ? 'Renvoyer le code' : sendLabel}
          </Button>
        )}
      </div>
      {!verified && send.isSuccess && (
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
