import type { FormEvent, ReactNode } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'

interface ProfileCardProps {
  title: string
  children: ReactNode
  submitLabel: string
  onSubmit: (event: FormEvent) => unknown
  isSubmitting: boolean
  error?: string | undefined
  /** Confirmation affichée après l'enregistrement. */
  success?: string | undefined
}

/** Une carte du profil avec son propre formulaire. */
export function ProfileCard({ title, children, submitLabel, onSubmit, isSubmitting, error, success }: ProfileCardProps) {
  return (
    <Card className="sm:p-gutter-xl">
      <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
      <form noValidate onSubmit={(event) => void onSubmit(event)} className="mt-gutter-md flex flex-col gap-gutter-md">
        {error && <FormAlert>{error}</FormAlert>}
        {children}
        <div className="flex flex-wrap items-center gap-gutter-md">
          <Button type="submit" variant="secondary" className="min-h-11" disabled={isSubmitting}>{submitLabel}</Button>
          <p role="status" className="text-body-md">{success}</p>
        </div>
      </form>
    </Card>
  )
}
