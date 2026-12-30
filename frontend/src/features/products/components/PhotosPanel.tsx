import { useMutation, useQueryClient } from '@tanstack/react-query'
import { FilePicker } from '@/components/forms/FilePicker'
import { FormAlert } from '@/components/forms/FormAlert'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Panel } from '@/components/workspace/parts'
import { toApiError } from '@/services/apiError'
import { postForm, put, remove } from '@/services/request'
import type { AdminProduct } from '../types'

export function PhotosPanel({ product, canEdit }: { product: AdminProduct; canEdit: boolean }) {
  const client = useQueryClient()
  const run = useMutation({ mutationFn: (action: () => Promise<unknown>) => action(), onSettled: () => client.invalidateQueries() })
  const error = run.error && toApiError(run.error)

  return (
    <Panel title="Photos" action={canEdit && <FilePicker label={run.isPending ? 'Envoi…' : 'Ajouter une photo'} file={null} disabled={run.isPending} onChange={(file) => file && run.mutate(() => postForm(`/admin/products/${product.id}/images`, {}, file))} />}>
      {product.images.length === 0 && <p className="mb-gutter-md">Aucune photo.</p>}
      <ul className="grid grid-cols-2 gap-gutter-md sm:grid-cols-3">
        {product.images.map((image, index) => (
          <li key={image.id} className="flex flex-col gap-gutter-sm rounded-md border border-border-subtle p-gutter-sm">
            <div className="relative overflow-hidden rounded">
              <ProductImage url={image.url} alt={image.alt_text ?? `Photo ${index + 1}`} />
              <span aria-hidden="true" className="absolute right-1 bottom-1 rounded bg-pure-white px-gutter-sm text-body-sm font-semibold">Photo {index + 1}</span>
              {image.is_primary && <span className="absolute top-1 left-1"><Badge tone="success">Principale</Badge></span>}
            </div>
            {canEdit && (
              <>
                {!image.is_primary && (
                  <Button variant="outline" className="min-h-11" disabled={run.isPending} onClick={() => run.mutate(() => put(`/admin/product-images/${image.id}`, { ...(image.alt_text && { alt_text: image.alt_text }), sort_order: image.sort_order, is_primary: 1 }))}>
                    En principale
                  </Button>
                )}
                <Button variant="outline" className="min-h-11 text-error" disabled={run.isPending} onClick={() => run.mutate(() => remove(`/admin/product-images/${image.id}`))}>Supprimer<span className="sr-only"> la photo {index + 1}</span></Button>
              </>
            )}
          </li>
        ))}
      </ul>
      {error && <div className="mt-gutter-md"><FormAlert>{error.fields.file ?? error.message}</FormAlert></div>}
    </Panel>
  )
}
