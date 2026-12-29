import { useId, type ReactNode, type Ref, type SelectHTMLAttributes } from 'react'
import { cn } from '@/utils/cn'

interface SelectFieldProps extends SelectHTMLAttributes<HTMLSelectElement> {
  label: string
  /** Libellé lu par les lecteurs d'écran, mais non affiché. */
  hideLabel?: boolean
  children: ReactNode
  ref?: Ref<HTMLSelectElement>
}

export function SelectField({ label, hideLabel = false, className, children, ...props }: SelectFieldProps) {
  const id = useId()

  return (
    <div>
      <label htmlFor={id} className={hideLabel ? 'sr-only' : 'mb-gutter-xs block font-label text-label-md text-dark-text'}>
        {label}
      </label>
      <select
        id={id}
        className={cn(
          'min-h-11 w-full rounded border border-border-subtle bg-pure-white px-gutter-md text-body-lg text-dark-text md:text-body-md',
          'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none',
          className,
        )}
        {...props}
      >
        {children}
      </select>
    </div>
  )
}
