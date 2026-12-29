import { cn } from '@/utils/cn'
import { MAX_PHOTOS } from '../review'

interface PhotoPickerProps {
  photos: string[]
  /** Dans l'ordre d'affichage ; la première est la photo principale. */
  selected: string[]
  onChange: (selected: string[]) => void
}

export function PhotoPicker({ photos, selected, onChange }: PhotoPickerProps) {
  const toggle = (url: string) => onChange(selected.includes(url) ? selected.filter((item) => item !== url) : [...selected, url])

  if (photos.length === 0) return <p className="text-light-on-surface-variant">Aucune photo trouvée sur la page du fournisseur.</p>

  return (
    <>
      <p className="mb-gutter-md text-light-on-surface-variant">
        {selected.length} sur {MAX_PHOTOS} au plus. La première choisie est la photo principale.
      </p>
      <ul className="grid grid-cols-3 gap-gutter-sm sm:grid-cols-4 md:grid-cols-6">
        {photos.map((url, index) => {
          const rank = selected.indexOf(url)
          const active = rank >= 0
          return (
            <li key={url}>
              <button
                type="button"
                aria-pressed={active}
                aria-label={`Photo ${index + 1}${rank === 0 ? ', principale' : ''}`}
                disabled={!active && selected.length >= MAX_PHOTOS}
                onClick={() => toggle(url)}
                className={cn(
                  'relative block w-full overflow-hidden rounded border-2 focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none disabled:opacity-40',
                  active ? 'border-express-orange' : 'border-border-subtle opacity-60 hover:opacity-100',
                )}
              >
                <img src={url} alt="" loading="lazy" referrerPolicy="no-referrer" className="aspect-square w-full bg-soft-gray object-cover" />
                {active && (
                  <span className="absolute top-gutter-xs left-gutter-xs rounded bg-express-orange px-gutter-sm font-label text-label-md text-on-express-orange">
                    {rank === 0 ? 'Principale' : rank + 1}
                  </span>
                )}
              </button>
            </li>
          )
        })}
      </ul>
    </>
  )
}
