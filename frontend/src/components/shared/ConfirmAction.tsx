import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'

interface ConfirmActionProps {
  label: string
  question: string
  confirm: string
  action: () => Promise<unknown>
}

/** Action définitive, confirmée avant l'envoi. */
export function ConfirmAction({ label, question, confirm, action }: ConfirmActionProps) {
  const client = useQueryClient()
  const [asking, setAsking] = useState(false)
  // Même après un refus : le statut a pu changer entre-temps.
  const run = useMutation({ mutationFn: action, onSettled: () => client.invalidateQueries() })

  if (!asking) {
    return <Button variant="outline" className="min-h-11 self-start text-light-on-surface-variant" onClick={() => setAsking(true)}>{label}</Button>
  }

  return (
    <Card className="flex w-full flex-col gap-gutter-md p-gutter-lg sm:p-gutter-xl">
      {run.error && <FormAlert>{toApiError(run.error).message}</FormAlert>}
      <p>{question}</p>
      <div className="flex flex-wrap gap-gutter-md">
        <Button variant="secondary" className="min-h-11" disabled={run.isPending} onClick={() => run.mutate()}>{confirm}</Button>
        <Button variant="outline" className="min-h-11" disabled={run.isPending} onClick={() => setAsking(false)}>Non, garder</Button>
      </div>
    </Card>
  )
}
