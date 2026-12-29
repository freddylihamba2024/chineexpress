import type { ReactNode } from 'react'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { toApiError } from '@/services/apiError'

/** Message centré : liste vide, page à compléter, confirmation. */
export function Notice({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <Card className="flex flex-col items-center gap-gutter-md px-gutter-lg py-section text-center">
      <p className="font-title text-title-lg text-primary-navy">{title}</p>
      {children}
    </Card>
  )
}

export function LoadError({ error, onRetry }: { error: unknown; onRetry: () => unknown }) {
  return (
    <div role="alert">
      <Notice title="Chargement impossible">
        <p className="text-light-on-surface-variant">{toApiError(error).message}</p>
        <Button variant="secondary" onClick={() => void onRetry()}>
          Réessayer
        </Button>
      </Notice>
    </div>
  )
}
