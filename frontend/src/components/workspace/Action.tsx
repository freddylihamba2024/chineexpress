import { useState } from 'react'
import { Button } from '@/components/ui/Button'
import type { ButtonVariant } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { RecordForm, type RecordFormProps } from './RecordForm'

interface ActionProps<Result> extends Omit<RecordFormProps<Result>, 'onCancel'> {
  /** Bouton qui ouvre le formulaire. */
  open: string
  openVariant?: ButtonVariant
  /** Conséquence de l'action, à lire avant de confirmer. */
  question?: string
}

/** Bouton qui ouvre un court formulaire, ou une simple confirmation. */
export function Action<Result>({ open, openVariant = 'outline', question, onDone, ...form }: ActionProps<Result>) {
  const [asking, setAsking] = useState(false)
  const [done, setDone] = useState(false)

  if (!asking) {
    return (
      <>
        <Button variant={openVariant} className="min-h-11" onClick={() => setAsking(true)}>{open}</Button>
        {done && <span role="status" className="self-center text-success-green">C’est fait</span>}
      </>
    )
  }

  return (
    <Card className="w-full border-primary-navy p-gutter-lg sm:p-gutter-xl">
      <h3 className="mb-gutter-md font-title text-title-lg text-primary-navy">{open}</h3>
      {question && <p className="mb-gutter-lg">{question}</p>}
      <RecordForm
        {...form}
        onCancel={() => setAsking(false)}
        onDone={async (result) => {
          await onDone?.(result)
          setDone(true)
          setAsking(false)
        }}
      />
    </Card>
  )
}
