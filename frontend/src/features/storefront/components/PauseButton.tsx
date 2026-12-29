import { Pause, Play } from 'lucide-react'
import { cn } from '@/utils/cn'

/** Met en pause une animation posée sur fond marine. Masqué quand les animations sont désactivées. */
export function PauseButton({ paused, onToggle, className }: { paused: boolean; onToggle: () => void; className?: string }) {
  const Icon = paused ? Play : Pause

  return (
    <button
      type="button"
      onClick={onToggle}
      aria-label={paused ? 'Relancer l’animation' : 'Mettre l’animation en pause'}
      className={cn('group absolute flex size-11 items-center justify-center text-on-primary-navy focus:outline-none motion-reduce:hidden', className)}
    >
      <span className="flex size-8 items-center justify-center rounded-full border border-pure-white/40 bg-primary-navy group-hover:bg-primary-navy-hover group-focus-visible:ring-2 group-focus-visible:ring-pure-white">
        <Icon className="size-3.5" aria-hidden="true" />
      </span>
    </button>
  )
}
