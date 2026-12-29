import { useMutation, useQueryClient } from '@tanstack/react-query'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { toApiError } from '@/services/apiError'
import { changeProductStatus } from '../api/products'
import type { ProductStatus } from '../types'

const next: Record<ProductStatus, { to: ProductStatus; label: string }[]> = {
  draft: [{ to: 'published', label: 'Publier' }],
  pending_review: [{ to: 'published', label: 'Publier' }, { to: 'rejected', label: 'Refuser' }],
  published: [{ to: 'draft', label: 'Retirer de la vente' }],
  rejected: [{ to: 'draft', label: 'Remettre en brouillon' }],
  archived: [{ to: 'draft', label: 'Remettre en brouillon' }],
}

interface StatusActionsProps {
  product: { id: number; name: string; status: ProductStatus }
  /** Propose aussi l'archivage. */
  full?: boolean
}

export function StatusActions({ product: { id, name, status }, full = false }: StatusActionsProps) {
  const client = useQueryClient()
  const change = useMutation({ mutationFn: (to: ProductStatus) => changeProductStatus(id, to), onSettled: () => client.invalidateQueries() })
  const actions = [...next[status], ...(full && status !== 'archived' ? [{ to: 'archived' as const, label: 'Archiver' }] : [])]

  return (
    <>
      {actions.map(({ to, label }) => (
        <Button key={to} variant={to === 'published' ? 'primary' : 'outline'} className="min-h-11" disabled={change.isPending} onClick={() => change.mutate(to)}>
          {label}<span className="sr-only"> : {name}</span>
        </Button>
      ))}
      {change.error && <div className="basis-full"><FormAlert>{toApiError(change.error).message}</FormAlert></div>}
    </>
  )
}
