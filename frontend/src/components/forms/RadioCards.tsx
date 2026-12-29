import type { InputHTMLAttributes, Ref } from 'react'
import { cn } from '@/utils/cn'

interface RadioCardsProps extends InputHTMLAttributes<HTMLInputElement> {
  legend: string
  choices: { value: string; label: string; detail?: string }[]
  ref?: Ref<HTMLInputElement>
}

/** Choix unique où toutes les possibilités restent visibles. « className » règle les colonnes. */
export function RadioCards({ legend, choices, className, ...props }: RadioCardsProps) {
  return (
    <fieldset className="min-w-0">
      <legend className="mb-gutter-xs font-label text-label-md text-dark-text">{legend}</legend>
      <div className={cn('grid gap-gutter-md', className)}>
        {choices.map(({ value, label, detail }) => (
          <label
            key={value}
            className="flex min-h-11 cursor-pointer items-center gap-gutter-md rounded-md border border-border-subtle bg-pure-white px-gutter-md py-gutter-sm outline-2 -outline-offset-2 outline-transparent hover:bg-soft-gray has-checked:bg-primary-navy-container has-checked:text-on-primary-navy-container has-checked:outline-primary-navy has-focus-visible:ring-2 has-focus-visible:ring-primary-navy has-focus-visible:ring-offset-2"
          >
            <input type="radio" value={value} className="size-4 shrink-0 accent-primary-navy outline-none" {...props} />
            <span className="min-w-0 break-words">
              <span className="block font-label text-label-lg">{label}</span>
              {detail && <span className="block text-body-sm tabular-nums">{detail}</span>}
            </span>
          </label>
        ))}
      </div>
    </fieldset>
  )
}
