import { useMutation, useQueryClient } from '@tanstack/react-query'
import { FormAlert } from '@/components/forms/FormAlert'
import { SelectField } from '@/components/forms/SelectField'
import { ProductImage } from '@/components/shared/ProductImage'
import { Panel } from '@/components/workspace/parts'
import { toApiError } from '@/services/apiError'
import { put } from '@/services/request'
import { photoGroup, sharedImage, variantOptions, variantsWith } from '@/utils/variantOptions'
import type { AdminProduct } from '../types'

const MIXED = 'mixed'

/** Une photo par couleur (ou par modèle), enregistrée pour toutes ses tailles d'un coup. */
export function VariantPhotos({ product }: { product: AdminProduct }) {
  const client = useQueryClient()
  const save = useMutation({
    mutationFn: ({ ids, image }: { ids: number[]; image: string }) =>
      put(`/admin/products/${product.id}/variant-image`, { variants: ids.map((id) => ({ id })), ...(image !== '' && { image_id: Number(image) }) }),
    onSettled: () => client.invalidateQueries(),
  })
  const { images, variants } = product
  if (variants.length < 2 || images.length === 0) return null

  const options = variantOptions(variants)
  const index = photoGroup(options)
  const group = options.groups[index]
  if (!group) return null

  return (
    <Panel title="Photo de chaque variante" help="Montrée au client quand il fait ce choix. Chaque changement est enregistré aussitôt.">
      <ul className="grid gap-gutter-md sm:grid-cols-2">
        {group.values.map((value) => {
          const members = variantsWith(variants, options, index, value)
          const shared = sharedImage(members)
          const mixed = shared === null && members.some(({ image_id }) => image_id !== null)
          return (
            <li key={value} className="flex items-end gap-gutter-sm">
              <div className="size-11 shrink-0 overflow-hidden rounded border border-border-subtle">
                <ProductImage url={images.find(({ id }) => id === shared)?.url ?? null} alt="" />
              </div>
              <div className="min-w-0 flex-1">
                <SelectField
                  label={value}
                  disabled={save.isPending}
                  value={mixed ? MIXED : String(shared ?? '')}
                  onChange={({ target }) => save.mutate({ ids: members.map(({ id }) => id), image: target.value })}
                >
                  {mixed && <option value={MIXED} disabled>Plusieurs photos</option>}
                  <option value="">Aucune</option>
                  {images.map(({ id }, position) => <option key={id} value={id}>Photo {position + 1}</option>)}
                </SelectField>
              </div>
            </li>
          )
        })}
      </ul>
      {save.error && <div className="mt-gutter-md"><FormAlert>{Object.values(toApiError(save.error).fields)[0] ?? toApiError(save.error).message}</FormAlert></div>}
    </Panel>
  )
}
